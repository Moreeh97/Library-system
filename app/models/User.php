<?php
class User {
    use LoggingTrait;
    use SearchableTrait;
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // إضافة مستخدم جديد
    public function create($data) {
        try {
            // التحقق من وجود البريد الإلكتروني
            if ($this->getByEmail($data['email'])) {
                throw new Exception("البريد الإلكتروني موجود مسبقاً");
            }
            
            $sql = "INSERT INTO users (name, email, phone, membership_type, address) 
                    VALUES (:name, :email, :phone, :membership_type, :address)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name' => htmlspecialchars($data['name']),
                ':email' => htmlspecialchars($data['email']),
                ':phone' => htmlspecialchars($data['phone'] ?? ''),
                ':membership_type' => htmlspecialchars($data['membership_type']),
                ':address' => htmlspecialchars($data['address'] ?? '')
            ]);
            
            $userId = $this->db->lastInsertId();
            $this->logActivity('CREATE', 'USER', $userId, null, "تم إضافة مستخدم: {$data['name']}");
            
            return $userId;
        } catch (PDOException $e) {
            $this->logError("Failed to create user: " . $e->getMessage());
            throw new Exception("فشل في إضافة المستخدم");
        }
    }
    
    // عرض جميع المستخدمين
    public function getAll($limit = 50, $offset = 0) {
        try {
            $sql = "SELECT * FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            $this->logError("Failed to get users: " . $e->getMessage());
            return [];
        }
    }
    
    // البحث عن مستخدم بالمعرف
    public function getById($id) {
        try {
            $sql = "SELECT * FROM users WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => (int)$id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            $this->logError("Failed to get user by id: " . $e->getMessage());
            return false;
        }
    }
    
    // البحث عن مستخدم بالبريد الإلكتروني
    public function getByEmail($email) {
        try {
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            $this->logError("Failed to get user by email: " . $e->getMessage());
            return false;
        }
    }
    
    // تحديث معلومات مستخدم
    public function update($id, $data) {
        try {
            // التحقق من عدم تكرار البريد الإلكتروني
            $existingUser = $this->getByEmail($data['email']);
            if ($existingUser && $existingUser['id'] != $id) {
                throw new Exception("البريد الإلكتروني موجود مسبقاً");
            }
            
            $sql = "UPDATE users SET 
                    name = :name, 
                    email = :email, 
                    phone = :phone, 
                    membership_type = :membership_type, 
                    address = :address,
                    status = :status
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                ':id' => (int)$id,
                ':name' => htmlspecialchars($data['name']),
                ':email' => htmlspecialchars($data['email']),
                ':phone' => htmlspecialchars($data['phone'] ?? ''),
                ':membership_type' => htmlspecialchars($data['membership_type']),
                ':address' => htmlspecialchars($data['address'] ?? ''),
                ':status' => htmlspecialchars($data['status'] ?? 'active')
            ]);
            
            if ($result) {
                $this->logActivity('UPDATE', 'USER', $id, null, "تم تحديث مستخدم: {$data['name']}");
            }
            
            return $result;
        } catch (PDOException $e) {
            $this->logError("Failed to update user: " . $e->getMessage());
            throw new Exception("فشل في تحديث المستخدم");
        }
    }
    
    // حذف مستخدم
    public function delete($id) {
        try {
            $user = $this->getById($id);
            if (!$user) {
                throw new Exception("المستخدم غير موجود");
            }
            
            $sql = "DELETE FROM users WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([':id' => (int)$id]);
            
            if ($result) {
                $this->logActivity('DELETE', 'USER', $id, null, "تم حذف مستخدم: {$user['name']}");
            }
            
            return $result;
        } catch (PDOException $e) {
            $this->logError("Failed to delete user: " . $e->getMessage());
            throw new Exception("فشل في حذف المستخدم");
        }
    }
    
    // عدد المستخدمين الإجمالي
    public function getTotalCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM users WHERE status = 'active'";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch();
            
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            $this->logError("Failed to get users count: " . $e->getMessage());
            return 0;
        }
    }
    
    // البحث عن المستخدمين
    public function search($query) {
        return $this->searchUsers($query);
    }
}
?>