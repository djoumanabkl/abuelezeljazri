<?php
class Language {
    private $db;
    private $current_language;
    private $translations = [];

    public function __construct($database) {
        $this->db = $database->getConnection();
        $this->detectLanguage();
        $this->loadTranslations();
    }

    // اكتشاف اللغة الحالية
    private function detectLanguage() {
        // التحقق من اللغة في الجلسة
        if (isset($_SESSION['language'])) {
            $this->current_language = $_SESSION['language'];
        }
        // التحقق من اللغة في الكوكيز
        elseif (isset($_COOKIE['language'])) {
            $this->current_language = $_COOKIE['language'];
        }
        // اكتشاف لغة المتصفح
        else {
            $browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            $this->current_language = in_array($browser_lang, ['ar', 'fr', 'en']) ? $browser_lang : 'ar';
        }

        // التحقق من وجود اللغة في قاعدة البيانات
        $query = "SELECT code FROM languages WHERE code = ? AND status = 'active'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$this->current_language]);
        
        if (!$stmt->fetch()) {
            $this->current_language = 'ar'; // اللغة الافتراضية
        }

        $_SESSION['language'] = $this->current_language;
        setcookie('language', $this->current_language, time() + (365 * 24 * 60 * 60), '/');
    }

    // تحميل الترجمات
    private function loadTranslations() {
        $query = "SELECT translation_key, translation_value 
                  FROM translations 
                  WHERE language_code = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$this->current_language]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->translations[$row['translation_key']] = $row['translation_value'];
        }
    }

    // الحصول على الترجمة
    public function get($key, $default = '') {
        return $this->translations[$key] ?? $default;
    }

    // تغيير اللغة
    public function setLanguage($language_code) {
        $query = "SELECT code FROM languages WHERE code = ? AND status = 'active'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$language_code]);
        
        if ($stmt->fetch()) {
            $this->current_language = $language_code;
            $_SESSION['language'] = $language_code;
            setcookie('language', $language_code, time() + (365 * 24 * 60 * 60), '/');
            $this->loadTranslations();
            return true;
        }
        return false;
    }

    // الحصول على اللغة الحالية
    public function getCurrentLanguage() {
        return $this->current_language;
    }

    // الحصول على جميع اللغات المتاحة
    public function getAvailableLanguages() {
        $query = "SELECT code, name, native_name, direction FROM languages WHERE status = 'active'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // دالة مساعدة للترجمة السريعة
    public static function trans($key, $default = '') {
        global $language;
        return $language->get($key, $default);
    }
}

// إنشاء كائن اللغة
$language = new Language($database);
?>