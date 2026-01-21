<?php
require_once 'config.php'; // $conn

class CategoryManager
{
    private $conn;
    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Get all categories with product counts
    public function getAllCategories()
    {
        $sql = "SELECT c.*, 
                (SELECT COUNT(*) FROM sub_categories sc WHERE sc.category_id = c.category_id) as subcategory_count,
                (SELECT COUNT(*) FROM products p 
                 JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id 
                 WHERE sc.category_id = c.category_id) as product_count
                FROM categories c 
                ORDER BY c.category_name";
        $res = $this->conn->query($sql);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    // Get category by ID with counts
    public function getCategoryById($id)
    {
        $sql = "SELECT c.*, 
                (SELECT COUNT(*) FROM sub_categories sc WHERE sc.category_id = c.category_id) as subcategory_count,
                (SELECT COUNT(*) FROM products p 
                 JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id 
                 WHERE sc.category_id = c.category_id) as product_count
                FROM categories c 
                WHERE c.category_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Add new category
    public function addCategory($name, $description, $status, $imagePath)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        $stmt = $this->conn->prepare("INSERT INTO categories (category_name, description, status, slug, image) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssss", $name, $description, $status, $slug, $imagePath);
        return $stmt->execute();
    }

    // Update category
    public function updateCategory($id, $name, $description, $status, $imagePath = null)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if ($imagePath) {
            $stmt = $this->conn->prepare("UPDATE categories SET category_name=?, description=?, status=?, slug=?, image=? WHERE category_id=?");
            $stmt->bind_param("sssssi", $name, $description, $status, $slug, $imagePath, $id);
        } else {
            $stmt = $this->conn->prepare("UPDATE categories SET category_name=?, description=?, status=?, slug=? WHERE category_id=?");
            $stmt->bind_param("ssssi", $name, $description, $status, $slug, $id);
        }
        return $stmt->execute();
    }

    // Delete category
    public function deleteCategory($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM categories WHERE category_id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Get all subcategories with category names and product counts
    public function getAllSubcategories()
    {
        $sql = "SELECT sc.*, c.category_name, 
                (SELECT COUNT(*) FROM products p WHERE p.sub_category_id = sc.sub_category_id) as product_count
                FROM sub_categories sc 
                JOIN categories c ON sc.category_id=c.category_id 
                ORDER BY c.category_name, sc.sub_category_name";
        $res = $this->conn->query($sql);
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    // Get subcategory by ID with product count
    public function getSubcategoryById($id)
    {
        $sql = "SELECT sc.*, c.category_name,
                (SELECT COUNT(*) FROM products p WHERE p.sub_category_id = sc.sub_category_id) as product_count
                FROM sub_categories sc 
                JOIN categories c ON sc.category_id=c.category_id 
                WHERE sc.sub_category_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Add subcategory
    public function addSubcategory($categoryId, $name, $description, $status, $imagePath)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        $stmt = $this->conn->prepare("INSERT INTO sub_categories (category_id, sub_category_name, description, status, slug, image) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isssss", $categoryId, $name, $description, $status, $slug, $imagePath);
        return $stmt->execute();
    }

    // Update subcategory
    public function updateSubcategory($id, $categoryId, $name, $description, $status, $imagePath = null)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        if ($imagePath) {
            $stmt = $this->conn->prepare("UPDATE sub_categories SET category_id=?, sub_category_name=?, description=?, status=?, slug=?, image=? WHERE sub_category_id=?");
            $stmt->bind_param("isssssi", $categoryId, $name, $description, $status, $slug, $imagePath, $id);
        } else {
            $stmt = $this->conn->prepare("UPDATE sub_categories SET category_id=?, sub_category_name=?, description=?, status=?, slug=? WHERE sub_category_id=?");
            $stmt->bind_param("issssi", $categoryId, $name, $description, $status, $slug, $id);
        }
        return $stmt->execute();
    }

    // Delete subcategory
    public function deleteSubcategory($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM sub_categories WHERE sub_category_id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // Get products by category ID
    public function getProductsByCategory($categoryId)
    {
        $sql = "SELECT p.* 
                FROM products p 
                JOIN sub_categories sc ON p.sub_category_id = sc.sub_category_id 
                WHERE sc.category_id = ? 
                ORDER BY p.product_name";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $categoryId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Get products by subcategory ID
    public function getProductsBySubcategory($subcategoryId)
    {
        $sql = "SELECT * FROM products WHERE sub_category_id = ? ORDER BY product_name";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $subcategoryId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$categoryManager = new CategoryManager($conn);

// Handle AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    // Handle file upload
    function uploadImage($file, $folder = 'uploads/categories/')
    {
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . "." . strtolower($ext);
        $path = $folder . $filename;
        if (move_uploaded_file($file['tmp_name'], $path)) {
            return $path;
        }
        return null;
    }

    try {
        // For sub-categories.php parent category dropdown
        if (isset($_POST['action']) && $_POST['action'] === 'get_all_categories') {
            $categories = $categoryManager->getAllCategories();
            echo json_encode(['success' => true, 'categories' => $categories]);
            exit;
        }

        switch ($_POST['action']) {
            case 'get_all_subcategories':
                $subcategories = $categoryManager->getAllSubcategories();
                $response = [
                    'success' => true,
                    'subcategories' => $subcategories
                ];
                break;

            case 'add_subcategory':
                $categoryId = $_POST['categoryId'] ?? null;
                $name = $_POST['name'] ?? '';
                $description = $_POST['description'] ?? '';
                $status = isset($_POST['status']) && $_POST['status'] === 'active' ? 'active' : 'inactive';
                $imagePath = uploadImage($_FILES['image'] ?? null);
                if ($categoryId && $name) {
                    $success = $categoryManager->addSubcategory($categoryId, $name, $description, $status, $imagePath);
                    $response = ['success' => $success, 'message' => $success ? 'Subcategory added!' : 'Failed to add subcategory'];
                } else {
                    $response['message'] = 'Parent category and name required';
                }
                break;

            case 'update_subcategory':
                $id = $_POST['id'] ?? null;
                $categoryId = $_POST['categoryId'] ?? null;
                $name = $_POST['name'] ?? '';
                $description = $_POST['description'] ?? '';
                $status = isset($_POST['status']) && $_POST['status'] === 'active' ? 'active' : 'inactive';
                $imagePath = uploadImage($_FILES['image'] ?? null);
                if ($id && $categoryId && $name) {
                    $success = $categoryManager->updateSubcategory($id, $categoryId, $name, $description, $status, $imagePath);
                    $response = ['success' => $success, 'message' => $success ? 'Subcategory updated!' : 'Failed to update subcategory'];
                } else {
                    $response['message'] = 'ID, parent category, and name required';
                }
                break;

            case 'delete_subcategory':
                $id = $_POST['id'] ?? null;
                if ($id) {
                    $success = $categoryManager->deleteSubcategory($id);
                    $response = ['success' => $success, 'message' => $success ? 'Subcategory deleted!' : 'Delete failed'];
                } else {
                    $response['message'] = 'ID required';
                }
                break;

            case 'get_subcategory':
                $id = $_POST['id'] ?? null;
                if ($id) {
                    $subcategory = $categoryManager->getSubcategoryById($id);
                    if ($subcategory) {
                        $response = ['success' => true, 'subcategory' => $subcategory];
                    } else {
                        $response['message'] = 'Not found';
                    }
                }
                break;

            case 'get_all_categories':
                $categories = $categoryManager->getAllCategories();
                $response = [
                    'success' => true,
                    'categories' => $categories
                ];
                break;

            case 'add_category':
                $name = $_POST['name'] ?? '';
                $description = $_POST['description'] ?? '';
                $status = isset($_POST['status']) && $_POST['status'] === 'active' ? 'active' : 'inactive';
                $imagePath = uploadImage($_FILES['image'] ?? null);
                if ($name) {
                    $success = $categoryManager->addCategory($name, $description, $status, $imagePath);
                    $response = ['success' => $success, 'message' => $success ? 'Category added!' : 'Failed to add category'];
                } else {
                    $response['message'] = 'Name required';
                }
                break;

            case 'update_category':
                $id = $_POST['id'] ?? null;
                $name = $_POST['name'] ?? '';
                $description = $_POST['description'] ?? '';
                $status = isset($_POST['status']) && $_POST['status'] === 'active' ? 'active' : 'inactive';
                $imagePath = uploadImage($_FILES['image'] ?? null);
                if ($id && $name) {
                    $success = $categoryManager->updateCategory($id, $name, $description, $status, $imagePath);
                    $response = ['success' => $success, 'message' => $success ? 'Category updated!' : 'Failed to update'];
                } else {
                    $response['message'] = 'ID and Name required';
                }
                break;

            case 'delete_category':
                $id = $_POST['id'] ?? null;
                if ($id) {
                    $success = $categoryManager->deleteCategory($id);
                    $response = ['success' => $success, 'message' => $success ? 'Category deleted!' : 'Delete failed'];
                } else {
                    $response['message'] = 'ID required';
                }
                break;

            case 'get_category':
                $id = $_POST['id'] ?? null;
                if ($id) {
                    $category = $categoryManager->getCategoryById($id);
                    if ($category) {
                        $response = ['success' => true, 'category' => $category];
                    } else {
                        $response['message'] = 'Not found';
                    }
                }
                break;

            case 'get_products_by_category':
                $categoryId = $_POST['category_id'] ?? null;
                if ($categoryId) {
                    $products = $categoryManager->getProductsByCategory($categoryId);
                    $response = ['success' => true, 'products' => $products];
                } else {
                    $response['message'] = 'Category ID required';
                }
                break;

            case 'get_products_by_subcategory':
                $subcategoryId = $_POST['subcategory_id'] ?? null;
                if ($subcategoryId) {
                    $products = $categoryManager->getProductsBySubcategory($subcategoryId);
                    $response = ['success' => true, 'products' => $products];
                } else {
                    $response['message'] = 'Subcategory ID required';
                }
                break;
        }
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }

    echo json_encode($response);
    exit;
}
