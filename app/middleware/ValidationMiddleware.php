<?php

class ValidationMiddleware {
    /**
     * Validar CSRF Token
     */
    public static function validateCsrf() {
        $session = Session::getInstance();
        $token = $_POST['_token'] ?? '';
        
        if (!$session->validateCsrfToken($token)) {
            http_response_code(403);
            die('Token CSRF inválido');
        }
        
        return true;
    }
    
    /**
     * Sanitizar datos de entrada
     */
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validar datos según reglas
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? '';
            $fieldRules = explode('|', $ruleSet);
            
            foreach ($fieldRules as $rule) {
                $error = self::applyRule($field, $value, $rule, $data);
                if ($error) {
                    $errors[$field][] = $error;
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Aplicar regla de validación
     */
    private static function applyRule($field, $value, $rule, $allData) {
        // Required
        if ($rule === 'required' && empty($value)) {
            return "El campo {$field} es requerido";
        }
        
        // Email
        if ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "El campo {$field} debe ser un email válido";
        }
        
        // Min length
        if (strpos($rule, 'min:') === 0) {
            $min = (int)substr($rule, 4);
            if (strlen($value) < $min) {
                return "El campo {$field} debe tener al menos {$min} caracteres";
            }
        }
        
        // Max length
        if (strpos($rule, 'max:') === 0) {
            $max = (int)substr($rule, 4);
            if (strlen($value) > $max) {
                return "El campo {$field} no debe tener más de {$max} caracteres";
            }
        }
        
        // Numeric
        if ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
            return "El campo {$field} debe ser numérico";
        }
        
        // Confirmed (password confirmation)
        if ($rule === 'confirmed') {
            $confirmField = $field . '_confirmation';
            if (!isset($allData[$confirmField]) || $value !== $allData[$confirmField]) {
                return "La confirmación de {$field} no coincide";
            }
        }
        
        // Unique (requires table:column)
        if (strpos($rule, 'unique:') === 0) {
            list($table, $column) = explode(',', substr($rule, 7));
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM {$table} WHERE {$column} = :value");
            $stmt->execute([':value' => $value]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                return "El {$field} ya está en uso";
            }
        }
        
        return null;
    }
}