<?php
/*
 * AI Declaration (Models / classes)
 * Your contribution: 69%
 *     I handled the data the business needs (products, bags, orders, payments, customers), the rules
 *     on top of it, and checking the queries.
 *     Why I did this myself: the data model reflects how the business actually works.
 * AI contribution: 31% (Claude by Anthropic, through Claude Code)
 *     AI drafted the prepared-statement database queries from my instructions.
 *     Why AI: to write secure prepared statements consistently.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Model: customers. SQL only — no HTML, no $_POST, no $_SESSION.
 */
class CustomerClass extends Database
{
    public function emailExists(string $email): bool
    {
        return $this->fetchOne(
            'SELECT customer_email FROM customer WHERE customer_email = ?', 's', [$email]
        ) !== null;
    }

    /** $hash must already be produced with password_hash(). */
    public function addCustomer(string $name, string $email, string $hash, string $country,
                                string $city, string $contact, ?string $address): int
    {
        return $this->insert(
            'INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country,
                                   customer_city, customer_contact, customer_address, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?, 2)',
            'sssssss', [$name, $email, $hash, $country, $city, $contact, $address]
        );
    }

    public function getCustomerByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM customer WHERE customer_email = ?', 's', [$email]);
    }

    public function getCustomerById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM customer WHERE customer_id = ?', 'i', [$id]);
    }

    /** Returns the customer row on success, false on failure. */
    public function login(string $email, string $pass)
    {
        $row = $this->getCustomerByEmail($email);
        // Guest-checkout records (role 3) are not accounts and can never sign in.
        if (!$row || (int) $row['user_role'] === ROLE_GUEST || !password_verify($pass, $row['customer_pass'])) {
            return false;
        }
        if (password_needs_rehash($row['customer_pass'], PASSWORD_BCRYPT)) {
            $this->updatePassword((int) $row['customer_id'], password_hash($pass, PASSWORD_BCRYPT));
        }
        return $row;
    }

    public function updateCustomer(int $id, string $name, string $country, string $city,
                                   string $contact, ?string $address): bool
    {
        $this->execute(
            'UPDATE customer SET customer_name = ?, customer_country = ?, customer_city = ?,
                                 customer_contact = ?, customer_address = ?
             WHERE customer_id = ?',
            'sssssi', [$name, $country, $city, $contact, $address, $id]
        );
        return true;
    }

    public function updateImage(int $id, ?string $filename): bool
    {
        $this->execute('UPDATE customer SET customer_image = ? WHERE customer_id = ?', 'si', [$filename, $id]);
        return true;
    }

    public function updatePassword(int $id, string $hash): bool
    {
        $this->execute('UPDATE customer SET customer_pass = ? WHERE customer_id = ?', 'si', [$hash, $id]);
        return true;
    }

    public function deleteCustomer(int $id): bool
    {
        return $this->execute('DELETE FROM customer WHERE customer_id = ?', 'i', [$id]) > 0;
    }

    public function getAllCustomers(string $search = ''): array
    {
        $sql = 'SELECT c.customer_id, c.customer_name, c.customer_email, c.customer_contact,
                       c.customer_city, c.user_role, c.created_at,
                       COUNT(o.order_id) AS order_count
                FROM customer c
                LEFT JOIN orders o ON o.customer_id = c.customer_id';
        if ($search !== '') {
            $like = '%' . $search . '%';
            return $this->fetchAll($sql . ' WHERE c.customer_name LIKE ? OR c.customer_email LIKE ?
                                           GROUP BY c.customer_id ORDER BY c.created_at DESC',
                                    'ss', [$like, $like]);
        }
        return $this->fetchAll($sql . ' GROUP BY c.customer_id ORDER BY c.created_at DESC');
    }

    // ---- Guest checkout --------------------------------------------------

    /** Creates a guest record (role 3) with an unusable random password. */
    public function addGuest(string $name, string $email, string $contact, string $city): int
    {
        $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);
        return $this->insert(
            'INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country,
                                   customer_city, customer_contact, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssssi', [$name, $email, $hash, 'Ghana', $city, $contact, ROLE_GUEST]
        );
    }

    public function updateGuest(int $id, string $name, string $contact, string $city): void
    {
        $this->execute('UPDATE customer SET customer_name = ?, customer_contact = ?, customer_city = ?
                        WHERE customer_id = ? AND user_role = ?',
                       'sssii', [$name, $contact, $city, $id, ROLE_GUEST]);
    }

    /** Turns a guest record into a normal account (keeps its past orders). */
    public function upgradeGuest(int $id, string $name, string $hash, string $country,
                                 string $city, string $contact, ?string $address): void
    {
        $this->execute('UPDATE customer SET customer_name = ?, customer_pass = ?, customer_country = ?,
                               customer_city = ?, customer_contact = ?, customer_address = ?, user_role = 2,
                               created_at = CURRENT_TIMESTAMP
                        WHERE customer_id = ? AND user_role = ?',
                       'ssssssii', [$name, $hash, $country, $city, $contact, $address, $id, ROLE_GUEST]);
    }

    public function setRole(int $id, int $role): bool
    {
        $this->execute('UPDATE customer SET user_role = ? WHERE customer_id = ?', 'ii', [$role, $id]);
        return true;
    }

    public function countCustomers(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM customer WHERE user_role = 2');
    }

    public function countAdmins(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM customer WHERE user_role = 1');
    }

    // ---- Brute-force protection ---------------------------------------

    public function recordFailedLogin(string $ip, string $email): void
    {
        $this->execute('INSERT INTO login_attempts (ip_add, email, attempted_at) VALUES (?, ?, NOW())',
                       'ss', [$ip, $email]);
    }

    public function recentFailedLogins(string $ip, string $email, int $minutes): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_add = ? AND email = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)',
            'ssi', [$ip, $email, $minutes]
        );
    }

    public function clearFailedLogins(string $ip, string $email): void
    {
        $this->execute('DELETE FROM login_attempts WHERE ip_add = ? AND email = ?', 'ss', [$ip, $email]);
    }

    // ---- Password reset (only the SHA-256 hash of each token is stored) ----

    public function createPasswordReset(int $customerId, string $tokenHash, int $minutesValid, string $ip): void
    {
        $this->execute(
            'INSERT INTO password_resets (customer_id, token_hash, expires_at, request_ip)
             VALUES (?, ?, NOW() + INTERVAL ? MINUTE, ?)',
            'isis', [$customerId, $tokenHash, $minutesValid, $ip]
        );
    }

    /** Requests made recently for this customer OR from this IP (rate limiting). */
    public function recentPasswordResets(int $customerId, string $ip, int $minutes): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM password_resets
             WHERE (customer_id = ? OR request_ip = ?) AND created_at > (NOW() - INTERVAL ? MINUTE)',
            'isi', [$customerId, $ip, $minutes]
        );
    }

    /** The reset row for a token hash, only if it is unused and not expired. */
    public function getValidPasswordReset(string $tokenHash): ?array
    {
        return $this->fetchOne(
            'SELECT pr.id, pr.customer_id, c.customer_email, c.customer_name
             FROM password_resets pr JOIN customer c ON c.customer_id = pr.customer_id
             WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()',
            's', [$tokenHash]
        );
    }

    /** Marks the used token AND every other open token for the customer as used. */
    public function closePasswordResets(int $customerId): void
    {
        $this->execute('UPDATE password_resets SET used_at = NOW() WHERE customer_id = ? AND used_at IS NULL',
                       'i', [$customerId]);
    }

    /** After a successful reset, lift any login lockout for this email. */
    public function clearFailedLoginsForEmail(string $email): void
    {
        $this->execute('DELETE FROM login_attempts WHERE email = ?', 's', [$email]);
    }
}
