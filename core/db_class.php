<?php
/*
 * AI Declaration (Core)
 * Your contribution: 60%
 *     I handled the security requirements (separate guest bags, safe sessions, HTTPS), and hosting on
 *     the server and the domain.
 *     Why I did this myself: I had to decide what the site must protect and where it runs.
 * AI contribution: 40% (Claude by Anthropic, through Claude Code)
 *     AI drafted the session, security header and proxy-trust code from my instructions.
 *     Why AI: security code is easy to get subtly wrong, so AI helped apply well-known safe patterns.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Database base class — connection only (+ small prepared-statement helpers).
 * Every Model in classes/ extends this class. All SQL lives in the Models.
 */
require_once __DIR__ . '/db_cred.php';

class Database
{
    /** @var mysqli */
    protected $conn;

    /** One shared connection per request, however many Models are created. */
    private static $shared = null;

    public function __construct()
    {
        if (self::$shared === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                self::$shared = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                self::$shared->set_charset('utf8mb4');
            } catch (mysqli_sql_exception $e) {
                error_log('DB connection failed: ' . $e->getMessage());
                http_response_code(500);
                die('Connection failed. Please try again later.');
            }
        }
        $this->conn = self::$shared;
    }

    /**
     * Prepare, bind and execute a statement. Every query that takes input
     * goes through here, so user data is never concatenated into SQL.
     */
    protected function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    /** SELECT many rows → array (empty array when nothing found, never false). */
    protected function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt   = $this->run($sql, $types, $params);
        $result = $stmt->get_result();
        $rows   = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /** SELECT one row → assoc array or null. */
    protected function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $stmt   = $this->run($sql, $types, $params);
        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    /** SELECT a single value (e.g. COUNT(*)). */
    protected function fetchValue(string $sql, string $types = '', array $params = [])
    {
        $row = $this->fetchOne($sql, $types, $params);
        return $row ? array_values($row)[0] : null;
    }

    /** INSERT/UPDATE/DELETE → number of affected rows. */
    protected function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->run($sql, $types, $params);
        $n    = $stmt->affected_rows;
        $stmt->close();
        return $n;
    }

    /** INSERT → new auto-increment id. */
    protected function insert(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->run($sql, $types, $params);
        $id   = (int) $this->conn->insert_id;
        $stmt->close();
        return $id;
    }
}
