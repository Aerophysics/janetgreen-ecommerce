<?php
/**
 * Controller: customers. Calls the Model and applies business rules.
 * Returns arrays — never echoes, never redirects.
 */
class CustomerController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES    = 15;

    private $model;

    public function __construct()
    {
        $this->model = new CustomerClass();
    }

    public function register(array $d): array
    {
        if ($this->model->emailExists($d['email'])) {
            return ['success' => false, 'error' => 'Email already registered. Please log in instead.'];
        }
        $hash = password_hash($d['password'], PASSWORD_BCRYPT);
        $id   = $this->model->addCustomer($d['name'], $d['email'], $hash, $d['country'],
                                          $d['city'], $d['contact'], $d['address'] ?: null);
        return ['success' => true, 'customer' => $this->model->getCustomerById($id)];
    }

    public function login(string $email, string $pass, string $ip): array
    {
        if ($this->model->recentFailedLogins($ip, $email, self::LOCKOUT_MINUTES) >= self::MAX_LOGIN_ATTEMPTS) {
            return ['success' => false,
                    'error'   => 'Too many failed attempts. Please wait ' . self::LOCKOUT_MINUTES . ' minutes and try again.'];
        }
        $row = $this->model->login($email, $pass);
        if (!$row) {
            $this->model->recordFailedLogin($ip, $email);
            return ['success' => false, 'error' => 'Incorrect email or password.'];
        }
        $this->model->clearFailedLogins($ip, $email);
        return ['success' => true, 'customer' => $row];
    }

    public function getCustomer(int $id): ?array
    {
        return $this->model->getCustomerById($id);
    }

    public function updateProfile(int $id, array $d): array
    {
        $this->model->updateCustomer($id, $d['name'], $d['country'], $d['city'], $d['contact'], $d['address'] ?: null);
        return ['success' => true];
    }

    /** Returns the previous filename so the action can delete the old file. */
    public function updateImage(int $id, string $filename): ?string
    {
        $old = $this->model->getCustomerById($id)['customer_image'] ?? null;
        $this->model->updateImage($id, $filename);
        return $old;
    }

    public function changePassword(int $id, string $current, string $new): array
    {
        $row = $this->model->getCustomerById($id);
        if (!$row || !password_verify($current, $row['customer_pass'])) {
            return ['success' => false, 'error' => 'Your current password is incorrect.'];
        }
        $this->model->updatePassword($id, password_hash($new, PASSWORD_BCRYPT));
        return ['success' => true];
    }

    // ---- Forgot password ------------------------------------------------

    private const RESET_MINUTES_VALID = 30;
    private const RESET_MAX_REQUESTS  = 3;   // per customer or IP ...
    private const RESET_WINDOW        = 15;  // ... in this many minutes

    /**
     * Creates a one-time reset token for $email.
     * Returns ['success' => true, 'token' => ..., 'customer' => row] when the account exists,
     * ['success' => true, 'token' => null] when it doesn't (the caller shows the same message
     * either way, so nobody can find out which emails are registered),
     * or ['success' => false, 'error' => ...] when rate-limited.
     */
    public function requestPasswordReset(string $email, string $ip): array
    {
        $customer = $this->model->getCustomerByEmail($email);
        if (!$customer) {
            return ['success' => true, 'token' => null];
        }
        if ($this->model->recentPasswordResets((int) $customer['customer_id'], $ip, self::RESET_WINDOW) >= self::RESET_MAX_REQUESTS) {
            return ['success' => false, 'error' => 'Too many reset requests. Please wait ' . self::RESET_WINDOW . ' minutes and try again.'];
        }
        $token = bin2hex(random_bytes(32));                       // 64 hex chars, sent to the customer
        $this->model->createPasswordReset((int) $customer['customer_id'], hash('sha256', $token), self::RESET_MINUTES_VALID, $ip);
        return ['success' => true, 'token' => $token, 'customer' => $customer, 'minutes' => self::RESET_MINUTES_VALID];
    }

    /** The customer a reset token belongs to, or null if the token is unknown, used or expired. */
    public function checkResetToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->model->getValidPasswordReset(hash('sha256', $token));
    }

    public function resetPassword(string $token, string $newPassword): array
    {
        $reset = $this->checkResetToken($token);
        if (!$reset) {
            return ['success' => false, 'error' => 'This reset link is invalid or has expired. Please request a new one.'];
        }
        $cid = (int) $reset['customer_id'];
        $this->model->updatePassword($cid, password_hash($newPassword, PASSWORD_BCRYPT));
        $this->model->closePasswordResets($cid);                  // the link can't be used again
        $this->model->clearFailedLoginsForEmail($reset['customer_email']);
        return ['success' => true];
    }

    public function deleteAccount(int $id, string $password): array
    {
        $row = $this->model->getCustomerById($id);
        if (!$row || !password_verify($password, $row['customer_pass'])) {
            return ['success' => false, 'error' => 'Password is incorrect. Account not deleted.'];
        }
        if ((int) $row['user_role'] === 1 && $this->model->countAdmins() <= 1) {
            return ['success' => false, 'error' => 'You are the only administrator. Promote another admin first.'];
        }
        $this->model->deleteCustomer($id);
        return ['success' => true, 'image' => $row['customer_image']];
    }

    public function getAllCustomers(string $search = ''): array
    {
        return $this->model->getAllCustomers($search);
    }

    public function setRole(int $targetId, int $role, int $actingAdminId): array
    {
        if (!in_array($role, [1, 2], true)) {
            return ['success' => false, 'error' => 'Invalid role.'];
        }
        if ($targetId === $actingAdminId && $role !== 1) {
            return ['success' => false, 'error' => 'You cannot remove your own admin rights.'];
        }
        if (!$this->model->getCustomerById($targetId)) {
            return ['success' => false, 'error' => 'Customer not found.'];
        }
        $this->model->setRole($targetId, $role);
        return ['success' => true];
    }

    public function countCustomers(): int
    {
        return $this->model->countCustomers();
    }
}
