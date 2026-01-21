<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Subcategories Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">
  <link rel="icon" type="image/x-icon" href="../favicon/favicon.ico">

    <style>
        /* Page specific styles */
        .page-content {
            display: none;
        }

        .page-content.active {
            display: block;
        }

        .category-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .stats-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .subcategory-tree-item {
            transition: all 0.2s ease;
        }

        .subcategory-tree-item:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <!-- All Subcategories Page -->
        <div class="page-content active" id="all-categories">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">All Subcategories</h1>
                    <div>
                        <button class="btn btn-primary page-nav-btn" data-page="add-category">
                            <i class="bi bi-plus-circle me-1"></i> Add New Subcategory
                        </button>
                    </div>
                </div>

                <div class="card dashboard-card mb-4">
                    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary">Product Subcategories</h6>
                        <div class="dropdown no-arrow">
                            <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                                <li><a class="dropdown-item" href="#" onclick="exportSubcategoriesCSV()">Export as CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="window.print()">Print</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="#" onclick="fetchSubcategories()">Refresh</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Image</th>
                                        <th>Parent Category</th>
                                        <th>Subcategory Name</th>
                                        <th>Products</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Dynamic rows rendered by JS -->
                                </tbody>
                            </table>
                        </div>
                        <nav aria-label="Page navigation example">
                            <ul class="pagination justify-content-center mt-4">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                                </li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add New Subcategory Page -->
        <div class="page-content" id="add-category">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Add New Subcategory</h1>
                    <button class="btn btn-secondary page-nav-btn" data-page="all-categories">
                        <i class="bi bi-arrow-left me-1"></i> Back to Subcategories
                    </button>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Subcategory Information</h6>
                            </div>
                            <div class="card-body">
                                <form id="addSubcategoryForm">
                                    <div class="mb-3">
                                        <label for="parentCategory" class="form-label">Parent Category</label>
                                        <select class="form-select" id="parentCategory" required>
                                            <option value="">Select Parent Category</option>
                                            <!-- Dynamic options will be populated -->
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="subcategoryName" class="form-label">Subcategory Name</label>
                                        <input type="text" class="form-control" id="subcategoryName" placeholder="Enter subcategory name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="subcategorySlug" class="form-label">Slug</label>
                                        <input type="text" class="form-control" id="subcategorySlug" placeholder="URL-friendly name">
                                        <div class="form-text">The "slug" is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="subcategoryDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="subcategoryDescription" rows="4" placeholder="Enter subcategory description"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="subcategoryImage" class="form-label">Subcategory Image</label>
                                        <input class="form-control" type="file" id="subcategoryImage" name="image">
                                        <div id="subcategoryImagePreview" class="mt-2"></div>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="subcategoryStatus" checked>
                                        <label class="form-check-label" for="subcategoryStatus">
                                            Active Subcategory
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Add Subcategory</button>
                                    <button type="reset" class="btn btn-outline-secondary ms-2">Reset</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Tips</h6>
                            </div>
                            <div class="card-body">
                                <h6>Naming Conventions</h6>
                                <p>Use clear and descriptive names for your subcategories to help customers find products easily.</p>

                                <h6>SEO Friendly</h6>
                                <p>Include relevant keywords in your subcategory descriptions to improve search engine visibility.</p>

                                <h6>Image Guidelines</h6>
                                <p>Use high-quality images with consistent dimensions for all subcategories (recommended: 600×400 pixels).</p>
                            </div>
                        </div>

                        <div class="card dashboard-card">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-outline-primary w-100 mb-2">
                                    <i class="bi bi-plus-circle me-2"></i> Add Multiple Subcategories
                                </button>
                                <button class="btn btn-outline-secondary w-100 mb-2">
                                    <i class="bi bi-download me-2"></i> Import from CSV
                                </button>
                                <button class="btn btn-outline-info w-100">
                                    <i class="bi bi-question-circle me-2"></i> Subcategory Guidelines
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manage Subcategories Page -->
        <div class="page-content" id="manage-categories">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Manage Subcategories</h1>
                    <div>
                        <button class="btn btn-primary page-nav-btn me-2" data-page="add-category">
                            <i class="bi bi-plus-circle me-1"></i> Add New
                        </button>
                        <button class="btn btn-secondary page-nav-btn" data-page="all-categories">
                            <i class="bi bi-list me-1"></i> View All
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Subcategory Hierarchy</h6>
                            </div>
                            <div class="card-body">
                                <div id="subcategoryTree">
                                    <ul class="list-group list-group-flush" id="subcategoryTreeList">
                                        <!-- Dynamic tree rendered by JS -->
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary">Edit Subcategory</h6>
                                <span class="badge bg-info" id="currentSubcategoryName">Select a subcategory</span>
                            </div>
                            <div class="card-body">
                                <form id="editSubcategoryForm">
                                    <input type="hidden" id="editSubcategoryId">
                                    <div class="mb-3">
                                        <label for="editParentCategory" class="form-label">Parent Category</label>
                                        <select class="form-select" id="editParentCategory" required>
                                            <option value="">Select Parent Category</option>
                                            <!-- Dynamic options will be populated -->
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editSubcategoryName" class="form-label">Subcategory Name</label>
                                        <input type="text" class="form-control" id="editSubcategoryName" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editSubcategorySlug" class="form-label">Slug</label>
                                        <input type="text" class="form-control" id="editSubcategorySlug">
                                    </div>
                                    <div class="mb-3">
                                        <label for="editSubcategoryDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="editSubcategoryDescription" rows="3"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editSubcategoryImage" class="form-label">Subcategory Image</label>
                                        <input class="form-control" type="file" id="editSubcategoryImage" name="image">
                                        <div id="editSubcategoryImagePreview" class="mt-2"></div>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="editSubcategoryStatus">
                                        <label class="form-check-label" for="editSubcategoryStatus">
                                            Active Subcategory
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Subcategory</button>
                                    <button type="button" class="btn btn-outline-danger ms-2" onclick="deleteCurrentSubcategory()">Delete Subcategory</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- PAGE NAVIGATION FUNCTION ---
        function showPage(pageId) {
            const pageContents = document.querySelectorAll('.page-content');
            pageContents.forEach(page => page.classList.remove('active'));
            document.getElementById(pageId).classList.add('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Page navigation
            const pageNavBtns = document.querySelectorAll('.page-nav-btn');
            const pageContents = document.querySelectorAll('.page-content');

            // Navigation button click
            pageNavBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const pageId = this.getAttribute('data-page');
                    showPage(pageId);
                });
            });

            // Auto-generate slug from subcategory name
            document.getElementById('subcategoryName').addEventListener('blur', function() {
                const name = this.value.trim();
                if (name && !document.getElementById('subcategorySlug').value) {
                    const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
                    document.getElementById('subcategorySlug').value = slug;
                }
            });

            // Auto-generate slug for edit form
            document.getElementById('editSubcategoryName').addEventListener('blur', function() {
                const name = this.value.trim();
                if (name && !document.getElementById('editSubcategorySlug').value) {
                    const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
                    document.getElementById('editSubcategorySlug').value = slug;
                }
            });

            // Populate parent category dropdowns
            populateParentCategories('parentCategory');
            populateParentCategories('editParentCategory');
        });

        function exportSubcategoriesCSV() {
            let csv = 'ID,Parent Category,Subcategory Name,Products,Status\n';
            allSubcategories.forEach(sub => {
                csv += `SUB-${sub.sub_category_id},${sub.category_name},${sub.sub_category_name},${sub.product_count || 0},${sub.status}\n`;
            });
            const blob = new Blob([csv], {
                type: 'text/csv'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'subcategories.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Populate parent category dropdown
        function populateParentCategories(selectId) {
            fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'action=get_all_categories'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.categories) {
                        const select = document.getElementById(selectId);
                        select.innerHTML = '<option value="">Select Parent Category</option>';
                        data.categories.forEach(cat => {
                            select.innerHTML += `<option value="${cat.category_id}">${cat.category_name}</option>`;
                        });
                    }
                });
        }
    </script>

    <script>
        // --- SUBCATEGORY CRUD AJAX LOGIC ---
        const apiUrl = 'categories-actions.php';

        // Pagination variables
        let currentSubcategoryPage = 1;
        let subcategoryPageSize = 10;
        let allSubcategories = [];

        // Fetch and render subcategories
        function fetchSubcategories() {
            fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'action=get_all_subcategories'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.subcategories) {
                        allSubcategories = data.subcategories;
                        renderSubcategoryTable(allSubcategories);
                        renderSubcategoryTree(allSubcategories);
                    }
                });
        }

        // Render subcategory table
        function renderSubcategoryTable(subcategories) {
            const tbody = document.querySelector('#all-categories tbody');
            tbody.innerHTML = '';

            // Pagination logic
            const start = (currentSubcategoryPage - 1) * subcategoryPageSize;
            const end = start + subcategoryPageSize;
            const paged = subcategories.slice(start, end);

            paged.forEach(sub => {
                let imgSrc = sub.image && sub.image !== '' ? sub.image : 'https://via.placeholder.com/60';
                tbody.innerHTML += `
                <tr>
                    <td>#SUB-${sub.sub_category_id}</td>
                    <td><img src="${imgSrc}" class="category-img" alt="${sub.sub_category_name}"></td>
                    <td>${sub.category_name}</td>
                    <td>${sub.sub_category_name}</td>
                    <td><span class="badge bg-primary stats-badge">${sub.product_count || 0} products</span></td>
                    <td><span class="badge bg-${sub.status === 'active' ? 'success' : 'warning'}">${sub.status.charAt(0).toUpperCase() + sub.status.slice(1)}</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editSubcategory(${sub.sub_category_id})"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteSubcategory(${sub.sub_category_id})"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            `;
            });
            renderSubcategoryPagination(subcategories.length);
        }

        function renderSubcategoryPagination(total) {
            const pagination = document.querySelector('#all-categories .pagination');
            if (!pagination) return;

            const pageCount = Math.ceil(total / subcategoryPageSize);
            let paginationHTML = `
                <li class="page-item ${currentSubcategoryPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="gotoSubcategoryPage(${currentSubcategoryPage - 1}); return false;">Previous</a>
                </li>
            `;

            for (let i = 1; i <= pageCount; i++) {
                paginationHTML += `<li class="page-item${i === currentSubcategoryPage ? ' active' : ''}"><a class="page-link" href="#" onclick="gotoSubcategoryPage(${i}); return false;">${i}</a></li>`;
            }

            paginationHTML += `
                <li class="page-item ${currentSubcategoryPage === pageCount ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="gotoSubcategoryPage(${currentSubcategoryPage + 1}); return false;">Next</a>
                </li>
            `;

            pagination.innerHTML = paginationHTML;
        }

        window.gotoSubcategoryPage = function(page) {
            if (page < 1 || page > Math.ceil(allSubcategories.length / subcategoryPageSize)) return;
            currentSubcategoryPage = page;
            renderSubcategoryTable(allSubcategories);
        }

        // Render subcategory tree
        function renderSubcategoryTree(subcategories) {
            const treeList = document.getElementById('subcategoryTreeList');
            treeList.innerHTML = '';

            if (subcategories.length === 0) {
                treeList.innerHTML = '<li class="list-group-item text-center text-muted">No subcategories found</li>';
                return;
            }

            // Group subcategories by parent category
            const grouped = {};
            subcategories.forEach(sub => {
                if (!grouped[sub.category_id]) {
                    grouped[sub.category_id] = {
                        category_name: sub.category_name,
                        subcategories: []
                    };
                }
                grouped[sub.category_id].subcategories.push(sub);
            });

            // Render the tree
            Object.values(grouped).forEach(group => {
                treeList.innerHTML += `
                    <li class="list-group-item subcategory-tree-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="bi bi-folder-fill text-warning me-2"></i>
                                <strong>${group.category_name}</strong>
                            </div>
                        </div>
                `;

                if (group.subcategories.length > 0) {
                    treeList.innerHTML += `<ul class="list-group list-group-flush mt-2">`;
                    group.subcategories.forEach(sub => {
                        treeList.innerHTML += `
                            <li class="list-group-item ps-5 subcategory-tree-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="bi bi-folder text-warning me-2"></i>
                                        ${sub.sub_category_name}
                                        <span class="badge bg-primary stats-badge ms-2">${sub.product_count || 0} products</span>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editSubcategory(${sub.sub_category_id})">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteSubcategory(${sub.sub_category_id})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </li>
                        `;
                    });
                    treeList.innerHTML += `</ul>`;
                }

                treeList.innerHTML += `</li>`;
            });
        }

        // Add Subcategory
        document.getElementById('addSubcategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData();
            formData.append('action', 'add_subcategory');
            formData.append('categoryId', form.parentCategory.value);
            formData.append('name', form.subcategoryName.value);
            formData.append('description', form.subcategoryDescription.value);
            formData.append('status', form.subcategoryStatus.checked ? 'active' : 'inactive');
            if (form.subcategoryImage.files[0]) {
                formData.append('image', form.subcategoryImage.files[0]);
            }

            fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        form.reset();
                        showPage('all-categories');
                        fetchSubcategories();
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });

        // Edit Subcategory (populate form)
        window.editSubcategory = function(id) {
            fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=get_subcategory&id=${id}`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.subcategory) {
                        showPage('manage-categories');
                        const sub = data.subcategory;

                        document.getElementById('editSubcategoryId').value = sub.sub_category_id;
                        document.getElementById('editSubcategoryName').value = sub.sub_category_name;
                        document.getElementById('editSubcategorySlug').value = sub.slug;
                        document.getElementById('editSubcategoryDescription').value = sub.description || '';
                        document.getElementById('editSubcategoryStatus').checked = sub.status === 'active';
                        document.getElementById('currentSubcategoryName').textContent = sub.sub_category_name;

                        // Set parent category
                        const parentSelect = document.getElementById('editParentCategory');
                        for (let i = 0; i < parentSelect.options.length; i++) {
                            if (parentSelect.options[i].value == sub.category_id) {
                                parentSelect.selectedIndex = i;
                                break;
                            }
                        }

                        // Show previous image preview
                        const previewDiv = document.getElementById('editSubcategoryImagePreview');
                        if (sub.image) {
                            previewDiv.innerHTML = `<img src="${sub.image}" alt="${sub.sub_category_name}" class="category-img" style="max-width:100px;max-height:100px;border-radius:8px;">`;
                        } else {
                            previewDiv.innerHTML = '';
                        }
                    }
                });
        }

        // Update Subcategory
        document.getElementById('editSubcategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData();
            formData.append('action', 'update_subcategory');
            formData.append('id', document.getElementById('editSubcategoryId').value);
            formData.append('categoryId', form.editParentCategory.value);
            formData.append('name', form.editSubcategoryName.value);
            formData.append('description', form.editSubcategoryDescription.value);
            formData.append('status', form.editSubcategoryStatus.checked ? 'active' : 'inactive');
            if (form.editSubcategoryImage.files[0]) {
                formData.append('image', form.editSubcategoryImage.files[0]);
            }

            fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        fetchSubcategories();
                        showPage('all-categories');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });

        // Delete Subcategory
        window.deleteSubcategory = function(id) {
            if (!confirm('Are you sure you want to delete this subcategory? This will also delete all products under it.')) return;

            const formData = new FormData();
            formData.append('action', 'delete_subcategory');
            formData.append('id', id);

            fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        fetchSubcategories();
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        // Delete current subcategory from edit form
        function deleteCurrentSubcategory() {
            const subcategoryId = document.getElementById('editSubcategoryId').value;
            if (subcategoryId) {
                deleteSubcategory(subcategoryId);
            } else {
                alert('No subcategory selected');
            }
        }

        // Initial fetch
        fetchSubcategories();
    </script>

</body>

</html>