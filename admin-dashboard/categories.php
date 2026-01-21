<?php
require_once 'config.php'; // $conn
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Mall - Categories Management</title>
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

        .category-tree-item {
            transition: all 0.2s ease;
        }

        .category-tree-item:hover {
            background-color: #f8f9fa;
        }

        .subcategory-item {
            border-left: 3px solid #e9ecef;
            padding-left: 1.5rem;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    <!-- Content -->
    <div id="content">
        <!-- All Categories Page -->
        <div class="page-content active" id="all-categories">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">All Categories</h1>
                    <div>
                        <button class="btn btn-primary page-nav-btn" data-page="add-category">
                            <i class="bi bi-plus-circle me-1"></i> Add New Category
                        </button>
                    </div>
                </div>

                <div class="card dashboard-card mb-4">
                    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary">Product Categories</h6>
                        <div class="dropdown no-arrow">
                            <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots-vertical"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                                <li><a class="dropdown-item" href="#" onclick="exportCategoriesCSV()">Export as CSV</a></li>
                                <li><a class="dropdown-item" href="#" onclick="window.print()">Print</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="#" onclick="fetchCategories()">Refresh</a></li>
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
                                        <th>Category Name</th>
                                        <th>Subcategories</th>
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

        <!-- Add New Category Page -->
        <div class="page-content" id="add-category">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Add New Category</h1>
                    <button class="btn btn-secondary page-nav-btn" data-page="all-categories">
                        <i class="bi bi-arrow-left me-1"></i> Back to Categories
                    </button>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Category Information</h6>
                            </div>
                            <div class="card-body">
                                <form id="addCategoryForm">
                                    <div class="mb-3">
                                        <label for="categoryName" class="form-label">Category Name</label>
                                        <input type="text" class="form-control" id="categoryName" placeholder="Enter category name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="categorySlug" class="form-label">Slug</label>
                                        <input type="text" class="form-control" id="categorySlug" placeholder="URL-friendly name">
                                        <div class="form-text">The "slug" is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="categoryDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="categoryDescription" rows="4" placeholder="Enter category description"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="categoryImage" class="form-label">Category Image</label>
                                        <input class="form-control" type="file" id="categoryImage" name="image">
                                        <div id="editCategoryImagePreview" class="mt-2"></div>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="categoryStatus" checked>
                                        <label class="form-check-label" for="categoryStatus">
                                            Active Category
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Add Category</button>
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
                                <p>Use clear and descriptive names for your categories to help customers find products easily.</p>

                                <h6>SEO Friendly</h6>
                                <p>Include relevant keywords in your category descriptions to improve search engine visibility.</p>

                                <h6>Image Guidelines</h6>
                                <p>Use high-quality images with consistent dimensions for all categories (recommended: 600×400 pixels).</p>
                            </div>
                        </div>

                        <div class="card dashboard-card">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-outline-primary w-100 mb-2">
                                    <i class="bi bi-plus-circle me-2"></i> Add Multiple Categories
                                </button>
                                <button class="btn btn-outline-secondary w-100 mb-2">
                                    <i class="bi bi-download me-2"></i> Import from CSV
                                </button>
                                <button class="btn btn-outline-info w-100">
                                    <i class="bi bi-question-circle me-2"></i> Category Guidelines
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manage Categories Page -->
        <div class="page-content" id="manage-categories">
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Manage Categories</h1>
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
                                <h6 class="m-0 font-weight-bold text-primary">Category Hierarchy</h6>
                            </div>
                            <div class="card-body">
                                <div id="categoryTree">
                                    <ul class="list-group list-group-flush" id="categoryTreeList">
                                        <!-- Dynamic tree rendered by JS -->
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card dashboard-card mb-4">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary">Edit Category</h6>
                                <span class="badge bg-info" id="currentCategoryName">Select a category</span>
                            </div>
                            <div class="card-body">
                                <form id="editCategoryForm">
                                    <input type="hidden" id="editCategoryId">
                                    <div class="mb-3">
                                        <label for="editCategoryName" class="form-label">Category Name</label>
                                        <input type="text" class="form-control" id="editCategoryName" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editCategorySlug" class="form-label">Slug</label>
                                        <input type="text" class="form-control" id="editCategorySlug">
                                    </div>
                                    <div class="mb-3">
                                        <label for="editCategoryDescription" class="form-label">Description</label>
                                        <textarea class="form-control" id="editCategoryDescription" rows="3"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="editCategoryImage" class="form-label">Category Image</label>
                                        <input class="form-control" type="file" id="editCategoryImage" name="image">
                                        <div id="editCategoryImagePreview" class="mt-2"></div>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="editCategoryStatus">
                                        <label class="form-check-label" for="editCategoryStatus">
                                            Active Category
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Category</button>
                                    <button type="button" class="btn btn-outline-danger ms-2" onclick="deleteCurrentCategory()">Delete Category</button>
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

            // Auto-generate slug from category name
            document.getElementById('categoryName').addEventListener('blur', function() {
                const name = this.value.trim();
                if (name && !document.getElementById('categorySlug').value) {
                    const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
                    document.getElementById('categorySlug').value = slug;
                }
            });

            // Auto-generate slug for edit form
            document.getElementById('editCategoryName').addEventListener('blur', function() {
                const name = this.value.trim();
                if (name && !document.getElementById('editCategorySlug').value) {
                    const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
                    document.getElementById('editCategorySlug').value = slug;
                }
            });
        });

        function exportCategoriesCSV() {
            let csv = 'ID,Category Name,Subcategories,Products,Status\n';
            allCategories.forEach(cat => {
                csv += `CAT-${cat.category_id},${cat.category_name},${cat.subcategory_count},${cat.product_count},${cat.status}\n`;
            });
            const blob = new Blob([csv], {
                type: 'text/csv'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'categories.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>

    <script>
        // --- CATEGORY CRUD AJAX LOGIC ---
        const apiUrl = 'categories-actions.php';

        // Pagination variables
        let currentCategoryPage = 1;
        let categoryPageSize = 10;
        let allCategories = [];
        let allSubcategories = [];

        // Fetch and render categories
        function fetchCategories() {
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
                        allCategories = data.categories;
                        renderCategoryTable(allCategories);
                    }
                });

            // Also fetch subcategories for the tree view
            fetchSubcategories();
        }

        // Fetch subcategories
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
                        renderCategoryTree(allCategories, allSubcategories);
                    }
                });
        }

        // Render category table
        function renderCategoryTable(categories) {
            const tbody = document.querySelector('#all-categories tbody');
            tbody.innerHTML = '';

            // Pagination logic
            const start = (currentCategoryPage - 1) * categoryPageSize;
            const end = start + categoryPageSize;
            const paged = categories.slice(start, end);

            paged.forEach(cat => {
                tbody.innerHTML += `
                <tr>
                    <td>#CAT-${cat.category_id}</td>
                    <td><img src="${cat.image || 'https://via.placeholder.com/60'}" class="category-img" alt="${cat.category_name}"></td>
                    <td>${cat.category_name}</td>
                    <td><span class="badge bg-info stats-badge">${cat.subcategory_count || 0} subcategories</span></td>
                    <td><span class="badge bg-primary stats-badge">${cat.product_count || 0} products</span></td>
                    <td><span class="badge bg-${cat.status === 'active' ? 'success' : 'warning'}">${cat.status.charAt(0).toUpperCase() + cat.status.slice(1)}</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editCategory(${cat.category_id})"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(${cat.category_id})"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            `;
            });
            renderCategoryPagination(categories.length);
        }

        function renderCategoryPagination(total) {
            const pagination = document.querySelector('#all-categories .pagination');
            if (!pagination) return;

            const pageCount = Math.ceil(total / categoryPageSize);
            let paginationHTML = `
                <li class="page-item ${currentCategoryPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="gotoCategoryPage(${currentCategoryPage - 1}); return false;">Previous</a>
                </li>
            `;

            for (let i = 1; i <= pageCount; i++) {
                paginationHTML += `<li class="page-item${i === currentCategoryPage ? ' active' : ''}"><a class="page-link" href="#" onclick="gotoCategoryPage(${i}); return false;">${i}</a></li>`;
            }

            paginationHTML += `
                <li class="page-item ${currentCategoryPage === pageCount ? 'disabled' : ''}">
                    <a class="page-link" href="#" onclick="gotoCategoryPage(${currentCategoryPage + 1}); return false;">Next</a>
                </li>
            `;

            pagination.innerHTML = paginationHTML;
        }

        window.gotoCategoryPage = function(page) {
            if (page < 1 || page > Math.ceil(allCategories.length / categoryPageSize)) return;
            currentCategoryPage = page;
            renderCategoryTable(allCategories);
        }

        // Render category tree (for manage-categories) with subcategories
        function renderCategoryTree(categories, subcategories) {
            const treeList = document.getElementById('categoryTreeList');
            treeList.innerHTML = '';

            if (categories.length === 0) {
                treeList.innerHTML = '<li class="list-group-item text-center text-muted">No categories found</li>';
                return;
            }

            categories.forEach(cat => {
                // Get subcategories for this category
                const categorySubs = subcategories.filter(sub => sub.category_id == cat.category_id);

                treeList.innerHTML += `
                    <li class="list-group-item category-tree-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="bi bi-folder-fill text-warning me-2"></i>
                                <strong>${cat.category_name}</strong>
                                <span class="badge bg-info stats-badge ms-2">${categorySubs.length} subcategories</span>
                                <span class="badge bg-primary stats-badge">${cat.product_count || 0} products</span>
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-primary me-1" onclick="editCategory(${cat.category_id})">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            </div>
                        </div>
                `;

                if (categorySubs.length > 0) {
                    treeList.innerHTML += `<ul class="list-group list-group-flush mt-2">`;
                    categorySubs.forEach(sub => {
                        treeList.innerHTML += `
                            <li class="list-group-item subcategory-item category-tree-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="bi bi-folder text-warning me-2"></i>
                                        ${sub.sub_category_name}
                                        <span class="badge bg-primary stats-badge ms-2">${sub.product_count || 0} products</span>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-pencil"></i>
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

        // Add Category
        document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData();
            formData.append('action', 'add_category');
            formData.append('name', form.categoryName.value);
            formData.append('description', form.categoryDescription.value);
            formData.append('status', form.categoryStatus.checked ? 'active' : 'inactive');
            if (form.categoryImage.files[0]) {
                formData.append('image', form.categoryImage.files[0]);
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
                        fetchCategories();
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });

        // Edit Category (populate form)
        window.editCategory = function(id) {
            fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=get_category&id=${id}`
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.category) {
                        showPage('manage-categories');
                        const cat = data.category;

                        document.getElementById('editCategoryId').value = cat.category_id;
                        document.getElementById('editCategoryName').value = cat.category_name;
                        document.getElementById('editCategorySlug').value = cat.slug;
                        document.getElementById('editCategoryDescription').value = cat.description || '';
                        document.getElementById('editCategoryStatus').checked = cat.status === 'active';
                        document.getElementById('currentCategoryName').textContent = cat.category_name;

                        // Show previous image preview
                        const previewDiv = document.getElementById('editCategoryImagePreview');
                        if (cat.image) {
                            previewDiv.innerHTML = `<img src="${cat.image}" alt="${cat.category_name}" class="category-img" style="max-width:100px;max-height:100px;border-radius:8px;">`;
                        } else {
                            previewDiv.innerHTML = '';
                        }
                    }
                });
        }

        // Update Category
        document.getElementById('editCategoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData();
            formData.append('action', 'update_category');
            formData.append('id', document.getElementById('editCategoryId').value);
            formData.append('name', form.editCategoryName.value);
            formData.append('description', form.editCategoryDescription.value);
            formData.append('status', form.editCategoryStatus.checked ? 'active' : 'inactive');
            if (form.editCategoryImage.files[0]) {
                formData.append('image', form.editCategoryImage.files[0]);
            }

            fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        fetchCategories();
                        showPage('all-categories');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });

        // Delete Category
        window.deleteCategory = function(id) {
            if (!confirm('Are you sure you want to delete this category? This will also delete all subcategories and products under it.')) return;

            const formData = new FormData();
            formData.append('action', 'delete_category');
            formData.append('id', id);

            fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        fetchCategories();
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        // Delete current category from edit form
        function deleteCurrentCategory() {
            const categoryId = document.getElementById('editCategoryId').value;
            if (categoryId) {
                deleteCategory(categoryId);
            } else {
                alert('No category selected');
            }
        }

        // Initial fetch
        fetchCategories();
    </script>

</body>

</html>