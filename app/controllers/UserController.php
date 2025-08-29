<?php
class UserController {
    use LoggingTrait;
    
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function index() {
        $page = $_GET['page'] ?? 1;
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        $users = $this->userModel->getAll($perPage, $offset);
        $totalUsers = $this->userModel->getTotalCount();
        $pagination = getPaginationInfo($totalUsers, $page, $perPage);
        
        include 'views/users/list.php';
    }
    
    public function add() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email']),
                    'phone' => sanitizeInput($_POST['phone']),
                    'membership_type' => sanitizeInput($_POST['membership_type']),
                    'address' => sanitizeInput($_POST['address'])
                ];
                
                if (empty($data['name']) || empty($data['email']) || empty($data['membership_type'])) {
                    throw new Exception("الحقول المطلوبة مفقودة");
                }
                
                if (!validateEmail($data['email'])) {
                    throw new Exception("البريد الإلكتروني غير صحيح");
                }
                
                $userId = $this->userModel->create($data);
                setFlashMessage('success', 'تم إضافة المستخدم بنجاح');
                redirect('?controller=user&action=list');
                
            } catch (Exception $e) {
                setFlashMessage('error', $e->getMessage());
            }
        }
        
        include 'views/users/add.php';
    }
    
    public function edit() {
        $id = $_GET['id'] ?? 0;
        $user = $this->userModel->getById($id);
        
        if (!$user) {
            setFlashMessage('error', 'المستخدم غير موجود');
            redirect('?controller=user&action=list');
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email']),
                    'phone' => sanitizeInput($_POST['phone']),
                    'membership_type' => sanitizeInput($_POST['membership_type']),
                    'address' => sanitizeInput($_POST['address']),
                    'status' => sanitizeInput($_POST['status'])
                ];
                
                if (!validateEmail($data['email'])) {
                    throw new Exception("البريد الإلكتروني غير صحيح");
                }
                
                $this->userModel->update($id, $data);
                setFlashMessage('success', 'تم تحديث المستخدم بنجاح');
                redirect('?controller=user&action=list');
                
            } catch (Exception $e) {
                setFlashMessage('error', $e->getMessage());
            }
        }
        
        include 'views/users/edit.php';
    }
    
    public function delete() {
        $id = $_GET['id'] ?? 0;
        
        try {
            $this->userModel->delete($id);
            setFlashMessage('success', 'تم حذف المستخدم بنجاح');
        } catch (Exception $e) {
            setFlashMessage('error', $e->getMessage());
        }
        
        redirect('?controller=user&action=list');
    }
    
    public function search() {
        $query = $_GET['q'] ?? '';
        $users = [];
        
        if (!empty($query)) {
            $users = $this->userModel->search($query);
        }
        
        include 'views/users/search.php';
    }
}
?>