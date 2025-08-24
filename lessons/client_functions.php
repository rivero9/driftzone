<?php

/**
 * Valida que un array de campos no esté vacío.
 *
 * @param array $fields Array de campos a validar.
 * @return bool Retorna true si al menos un campo está vacío, false si todos tienen contenido.
 */
function isNull(array $fields): bool {
    foreach ($fields as $field) {
        if (trim($field) === '') {
            return true;
        }
    }
    return false;
}

/**
 * Valida el formato de una dirección de correo electrónico.
 *
 * @param string $email
 * @return bool
 */
function isEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Valida que las contraseñas coincidan y cumplan con una longitud mínima.
 *
 * @param string $password
 * @param string $re_password
 * @param int $minLength
 * @return bool
 */
function validatePassword(string $password, string $re_password, int $minLength = 8): bool {
    if (strlen($password) < $minLength) {
        return false;
    }
    return $password === $re_password;
}

/**
 * Valida el formato de un número de teléfono (ej. 04141234567 o 02121234567).
 *
 * @param string $phone
 * @return bool
 */
function validatePhone(string $phone): bool {
    return preg_match("/^(\+?58|0)?[24]\d{9}$/", trim($phone));
}

/**
 * Valida el formato de una cédula de identidad para Venezuela (ej. V12345678).
 *
 * @param string $ci
 * @return bool
 */
function validateCi(string $ci): bool {
    return preg_match("/^[VEJGP]\d{6,8}$/", trim($ci));
}

/**
 * Revisa si el nombre de usuario ya existe en la base de datos.
 *
 * @param string $user
 * @param PDO $con
 * @return bool
 */
function validateUserExists(string $user, PDO $con): bool {
    $sql = $con->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ? LIMIT 1");
    $sql->execute([$user]);
    return $sql->fetchColumn() > 0;
}

/**
 * Revisa si el email ya existe en la base de datos.
 *
 * @param string $email
 * @param PDO $con
 * @return bool
 */
function validateEmailExists(string $email, PDO $con): bool {
    $sql = $con->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ? LIMIT 1");
    $sql->execute([$email]);
    return $sql->fetchColumn() > 0;
}

/**
 * Genera un token aleatorio para la activación o recuperación.
 *
 * @return string
 */
function generateToken(): string {
    return bin2hex(random_bytes(16));
}

/**
 * Registra un nuevo cliente y devuelve su ID.
 *
 * @param array $data_client
 * @param PDO $con
 * @return int
 */
function clientRegister(array $data_client, PDO $con): int {
    $sql = $con->prepare("INSERT INTO clientes (nombres, apellidos, telefono, ci, id_usuario, fecha_creacion) VALUES (?, ?, ?, ?, ?, NOW())");
    $sql->execute($data_client);
    return $con->lastInsertId();
}

/**
 * Registra el usuario con su cliente y devuelve el ID del usuario.
 *
 * @param array $data_user
 * @param PDO $con
 * @return int
 */
function userRegister(array $data_user, PDO $con): int {
    $sql = $con->prepare("INSERT INTO usuarios (usuario, email, password, token_activation) VALUES (?, ?, ?, ?)");
    $sql->execute($data_user);
    return $con->lastInsertId();
}


function login($email, $password, $con) {
    $sql = $con->prepare("SELECT id, usuario, password, activo, es_admin FROM usuarios WHERE email=? LIMIT 1");
    $sql->execute([$email]);
    $row = $sql->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        if (password_verify($password, $row['password'])) {
            if ($row['activo'] == 1) {
                // Autenticación exitosa
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['es_admin'] = $row['es_admin'];
                $_SESSION['user_name'] = $row['usuario'];
                return ['success' => true, 'error' => null];
            } else {
                return ['success' => false, 'error' => 'Tu cuenta aún no ha sido activada.'];
            }
        }
    }
    
    return ['success' => false, 'error' => 'El email o la contraseña son incorrectos.'];
}