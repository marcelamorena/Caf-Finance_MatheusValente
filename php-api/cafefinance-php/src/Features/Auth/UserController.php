<?php

require_once __DIR__ . '/User.php';

class UserController
{
    private const MAX_LOGIN_ATTEMPTS = 3;
    private const LOGIN_LOCK_SECONDS = 900;

    private User $userModel;

    public function __construct()
    {
        // Controller coordena o caso de uso e delega persistencia ao model.
        $this->userModel = new User();
    }

    public function register(): void
    {
        // Le o JSON enviado pelo Angular no corpo da requisicao.
        $body = json_decode(file_get_contents('php://input'), true);

        if (!is_array($body)) {
            $this->respond(400, [
                'success' => false,
                'message' => 'JSON invalido.'
            ]);
        }

        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = trim($body['password'] ?? '');
        $confirmarSenha = trim($body['confirmarSenha'] ?? '');

        // Validacoes de entrada ficam antes de qualquer acesso ao banco.
        if ($name === '' || $email === '' || $password === '' || $confirmarSenha === '') {
            $this->respond(400, [
                'success' => false,
                'message' => 'Preencha todos os campos.'
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->respond(400, [
                'success' => false,
                'message' => 'E-mail invalido.'
            ]);
        }

        if ($password !== $confirmarSenha) {
            $this->respond(400, [
                'success' => false,
                'message' => 'As senhas precisam ser iguais.'
            ]);
        }

        try {
            // Regra de negocio: nao permite cadastrar o mesmo email duas vezes.
            if ($this->userModel->findByEmail($email)) {
                $this->respond(409, [
                    'success' => false,
                    'message' => 'Este e-mail ja esta cadastrado.'
                ]);
            }

            $user = $this->userModel->create($name, $email, $password);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];

            $this->respond(201, [
                'success' => true,
                'message' => 'Usuario cadastrado com sucesso.',
                'user' => $user
            ]);
        } catch (Throwable $erro) {
            $this->respond(500, [
                'success' => false,
                'message' => 'Erro ao cadastrar usuario.'
            ]);
        }
    }

    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true);

        if (!is_array($body)) {
            $this->respond(400, [
                'success' => false,
                'message' => 'JSON invalido.'
            ]);
        }

        $email = trim($body['email'] ?? '');
        $password = trim($body['password'] ?? '');

        if ($email === '' || $password === '') {
            $this->respond(400, [
                'success' => false,
                'message' => 'Preencha todos os campos.'
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->respond(400, [
                'success' => false,
                'message' => 'E-mail invalido.'
            ]);
        }

        try {
            $loginKey = strtolower($email);

            if ($this->isLoginBlocked($loginKey)) {
                $this->respond(429, [
                    'success' => false,
                    'message' => 'Muitas tentativas de login. Tente novamente em 15 minutos.'
                ]);
            }

            $user = $this->userModel->findByEmailForLogin($email);

            if (!$user || !password_verify($password, $user['password_hash'] ?? '')) {
                $remainingAttempts = $this->registerFailedLogin($loginKey);

                if ($remainingAttempts <= 0) {
                    $this->respond(429, [
                        'success' => false,
                        'message' => 'Muitas tentativas de login. Tente novamente em 15 minutos.'
                    ]);
                }

                $this->respond(401, [
                    'success' => false,
                    'message' => "E-mail ou senha invalidos. Tentativas restantes: {$remainingAttempts}."
                ]);
            }

            $this->clearLoginAttempts($loginKey);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];

            unset($user['password_hash']);

            $this->respond(200, [
                'success' => true,
                'message' => 'Login realizado com sucesso.',
                'user' => $user
            ]);
        } catch (Throwable $erro) {
            $this->respond(500, [
                'success' => false,
                'message' => 'Erro ao realizar login.'
            ]);
        }
    }

    public function perfil(): void
    {
        $userId = $this->requireAuth();
        $user = $this->userModel->findById($userId);

        if (!$user) {
            $this->respond(404, [
                'success' => false,
                'message' => 'Usuario nao encontrado.'
            ]);
        }

        $this->respond(200, [
            'success' => true,
            'message' => 'Usuario autenticado.',
            'user' => $user
        ]);
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        $this->respond(200, [
            'success' => true,
            'message' => 'Logout realizado com sucesso.'
        ]);
    }

    private function requireAuth(): int
    {
        if (!isset($_SESSION['user_id'])) {
            $this->respond(401, [
                'success' => false,
                'message' => 'Usuario nao autenticado.'
            ]);
        }

        return (int) $_SESSION['user_id'];
    }

    private function isLoginBlocked(string $loginKey): bool
    {
        $this->ensureLoginAttemptStore();
        $attempt = $_SESSION['login_attempts'][$loginKey] ?? null;

        if (!$attempt || ($attempt['count'] ?? 0) < self::MAX_LOGIN_ATTEMPTS) {
            return false;
        }

        $lockedAt = (int) ($attempt['locked_at'] ?? time());

        if ((time() - $lockedAt) >= self::LOGIN_LOCK_SECONDS) {
            $this->clearLoginAttempts($loginKey);
            return false;
        }

        return true;
    }

    private function registerFailedLogin(string $loginKey): int
    {
        $this->ensureLoginAttemptStore();
        $attempt = $_SESSION['login_attempts'][$loginKey] ?? [
            'count' => 0,
            'locked_at' => null,
        ];

        $attempt['count'] = ((int) $attempt['count']) + 1;

        if ($attempt['count'] >= self::MAX_LOGIN_ATTEMPTS) {
            $attempt['locked_at'] = time();
        }

        $_SESSION['login_attempts'][$loginKey] = $attempt;

        return max(0, self::MAX_LOGIN_ATTEMPTS - (int) $attempt['count']);
    }

    private function clearLoginAttempts(string $loginKey): void
    {
        if (isset($_SESSION['login_attempts'][$loginKey])) {
            unset($_SESSION['login_attempts'][$loginKey]);
        }
    }

    private function ensureLoginAttemptStore(): void
    {
        if (!isset($_SESSION['login_attempts']) || !is_array($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = [];
        }
    }

    private function respond(int $statusCode, array $data): void
    {
        // Padroniza respostas JSON da API.
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
}
