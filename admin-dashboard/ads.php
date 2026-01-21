<?php
require_once './config.php'; // include your DB connection

// --- Handle Add/Edit ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_title = $_POST['ad_title'] ?? '';
    $ad_description = $_POST['ad_description'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    $link = $_POST['link'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $ad_id = $_POST['ad_id'] ?? null;

    if ($ad_id) {
        // Update
        $stmt = $conn->prepare("UPDATE ads SET ad_title=?, ad_description=?, image_url=?, link=?, start_date=?, end_date=? WHERE ad_id=?");
        $stmt->bind_param("ssssssi", $ad_title, $ad_description, $image_url, $link, $start_date, $end_date, $ad_id);
        $stmt->execute();
        $stmt->close();
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO ads (ad_title, ad_description, image_url, link, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $ad_title, $ad_description, $image_url, $link, $start_date, $end_date);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- Handle Delete ---
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM ads WHERE ad_id=?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    $stmt->close();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- Fetch all ads ---
$result = $conn->query("SELECT * FROM ads ORDER BY created_at DESC");
$ads = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Advertisement Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">

    <style>
        .ad-image {
            max-width: 100px;
            max-height: 80px;
            object-fit: contain;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <div class="container-fluid my-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-3">Advertisement Management</h2>
                    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#adModal">
                        <i class="fa fa-plus"></i> Add New Ad
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Description</th>
                                    <th>Image</th>
                                    <th>Link</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ads as $ad): ?>
                                    <tr class="text-center">
                                        <td><?= $ad['ad_id'] ?></td>
                                        <td class="text-start"><?= htmlspecialchars($ad['ad_title']) ?></td>
                                        <td class="text-start"><?= htmlspecialchars($ad['ad_description']) ?></td>
                                        <td>
                                            <?php if ($ad['image_url']): ?>
                                                <img src="<?= $ad['image_url'] ?>" class="ad-image rounded border">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ad['link']): ?>
                                                <a href="<?= $ad['link'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    Visit
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($ad['start_date'])) ?></td>
                                        <td><?= date('d M Y, H:i', strtotime($ad['end_date'])) ?></td>
                                        <td class="d-flex justify-content-center gap-2">
                                            <button class="btn btn-sm btn-info edit-btn"
                                                data-id="<?= $ad['ad_id'] ?>"
                                                data-title="<?= htmlspecialchars($ad['ad_title'], ENT_QUOTES) ?>"
                                                data-description="<?= htmlspecialchars($ad['ad_description'], ENT_QUOTES) ?>"
                                                data-image="<?= htmlspecialchars($ad['image_url'], ENT_QUOTES) ?>"
                                                data-link="<?= htmlspecialchars($ad['link'], ENT_QUOTES) ?>"
                                                data-start="<?= date('Y-m-d\TH:i', strtotime($ad['start_date'])) ?>"
                                                data-end="<?= date('Y-m-d\TH:i', strtotime($ad['end_date'])) ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#adModal">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?= $ad['ad_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this ad?')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="adModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content" id="adForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Advertisement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="ad_id" id="ad_id">
                    <div class="mb-3">
                        <label>Title</label>
                        <input type="text" class="form-control" name="ad_title" id="ad_title" required>
                    </div>
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea class="form-control" name="ad_description" id="ad_description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Image URL</label>
                        <input type="url" class="form-control" name="image_url" id="image_url">
                    </div>
                    <div class="mb-3">
                        <label>Link</label>
                        <input type="url" class="form-control" name="link" id="link">
                    </div>
                    <div class="mb-3">
                        <label>Start Date</label>
                        <input type="datetime-local" class="form-control" name="start_date" id="start_date" required>
                    </div>
                    <div class="mb-3">
                        <label>End Date</label>
                        <input type="datetime-local" class="form-control" name="end_date" id="end_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="modalSubmit">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('modalTitle').textContent = 'Edit Advertisement';
                document.getElementById('ad_id').value = this.dataset.id;
                document.getElementById('ad_title').value = this.dataset.title;
                document.getElementById('ad_description').value = this.dataset.description;
                document.getElementById('image_url').value = this.dataset.image;
                document.getElementById('link').value = this.dataset.link;
                document.getElementById('start_date').value = this.dataset.start;
                document.getElementById('end_date').value = this.dataset.end;
            });
        });

        // Reset modal on close for "Add New" purpose
        var adModal = document.getElementById('adModal');
        adModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').textContent = 'Add New Advertisement';
            document.getElementById('adForm').reset();
            document.getElementById('ad_id').value = '';
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="./assets/js/index.js"></script>

</body>

</html>