<?php
class Book {
    use LoggingTrait;
    use SearchableTrait;
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // إضافة كتاب جديد
    public function create($data) {
        try {
            $sql = "INSERT INTO books (title, author, isbn, category, description, publication_year, total_copies, available_copies) 
                    VALUES (:title, :author, :isbn, :category, :description, :publication_year, :total_copies, :available_copies)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':title' => htmlspecialchars($data['title']),
                ':author' => htmlspecialchars($data['author']),
                ':isbn' => htmlspecialchars($data['isbn']),
                ':category' => htmlspecialchars($data['category']),
                ':description' => htmlspecialchars($data['description'] ?? ''),
                ':publication_year' => (int)$data['publication_year'],
                ':total_copies' => (int)$data['total_copies'],
                ':available_copies' => (int)$data['total_copies']
            ]);
            
            $bookId = $this->db->lastInsertId();
            $this->logActivity('CREATE', 'BOOK', $bookId, null, "تم إضافة كتاب: {$data['title']}");
            
            return $bookId;
        } catch (PDOException $e) {
            $this->logError("Failed to create book: " . $e->getMessage());
            throw new Exception("فشل في إضافة الكتاب");
        }
    }
    
    // عرض جميع الكتب
    public function getAll($limit = 50, $offset = 0) {
        try {
            $sql = "SELECT * FROM books ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            $this->logError("Failed to get books: " . $e->getMessage());
            return [];
        }
    }
    
    // البحث عن كتاب بالمعرف
    public function getById($id) {
        try {
            $sql = "SELECT * FROM books WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => (int)$id]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            $this->logError("Failed to get book by id: " . $e->getMessage());
            return false;
        }
    }
    
    // تحديث معلومات كتاب
    public function update($id, $data) {
        try {
            $sql = "UPDATE books SET 
                    title = :title, 
                    author = :author, 
                    isbn = :isbn, 
                    category = :category, 
                    description = :description, 
                    publication_year = :publication_year, 
                    total_copies = :total_copies
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                ':id' => (int)$id,
                ':title' => htmlspecialchars($data['title']),
                ':author' => htmlspecialchars($data['author']),
                ':isbn' => htmlspecialchars($data['isbn']),
                ':category' => htmlspecialchars($data['category']),
                ':description' => htmlspecialchars($data['description'] ?? ''),
                ':publication_year' => (int)$data['publication_year'],
                ':total_copies' => (int)$data['total_copies']
            ]);
            
            if ($result) {
                $this->logActivity('UPDATE', 'BOOK', $id, null, "تم تحديث كتاب: {$data['title']}");
            }
            
            return $result;
        } catch (PDOException $e) {
            $this->logError("Failed to update book: " . $e->getMessage());
            throw new Exception("فشل في تحديث الكتاب");
        }
    }
    
    // حذف كتاب
    public function delete($id) {
        try {
            $book = $this->getById($id);
            if (!$book) {
                throw new Exception("الكتاب غير موجود");
            }
            
            $sql = "DELETE FROM books WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([':id' => (int)$id]);
            
            if ($result) {
                $this->logActivity('DELETE', 'BOOK', $id, null, "تم حذف كتاب: {$book['title']}");
            }
            
            return $result;
        } catch (PDOException $e) {
            $this->logError("Failed to delete book: " . $e->getMessage());
            throw new Exception("فشل في حذف الكتاب");
        }
    }
    
    // تحديث عدد النسخ المتاحة
    public function updateAvailableCopies($id, $available_copies) {
        try {
            $sql = "UPDATE books SET available_copies = :available_copies WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([
                ':id' => (int)$id,
                ':available_copies' => (int)$available_copies
            ]);
        } catch (PDOException $e) {
            $this->logError("Failed to update available copies: " . $e->getMessage());
            throw new Exception("فشل في تحديث عدد النسخ المتاحة");
        }
    }
    
    // عدد الكتب الإجمالي
    public function getTotalCount() {
        try {
            $sql = "SELECT COUNT(*) as count FROM books";
            $stmt = $this->db->query($sql);
            $result = $stmt->fetch();
            
            return $result ? $result['count'] : 0;
        } catch (PDOException $e) {
            $this->logError("Failed to get books count: " . $e->getMessage());
            return 0;
        }
    }
    
    // البحث عن الكتب
    public function search($query) {
        return $this->searchBooks($query);
    }
}
?>