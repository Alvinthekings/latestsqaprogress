<?php

/**
 * Laravel Compatibility Layer for Standalone Test Execution
 * Provides Laravel-like functionality when Laravel framework is not available
 */

// Define Laravel Hash facade
if (!class_exists('Illuminate\Support\Facades\Hash')) {
    class_alias('HashFacade', 'Illuminate\Support\Facades\Hash');
}

class HashFacade
{
    public static function make($value)
    {
        return password_hash($value, PASSWORD_BCRYPT);
    }
    
    public static function check($value, $hashedValue)
    {
        return password_verify($value, $hashedValue);
    }
}

// Define Laravel Str class
if (!class_exists('Illuminate\Support\Str')) {
    class_alias('StrClass', 'Illuminate\Support\Str');
}

class StrClass
{
    public static function random($length)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}

// Extend DateTime with Laravel-like methods
if (!class_exists('Carbon\Carbon')) {
    class_alias('CarbonDateTime', 'Carbon\Carbon');
}

class CarbonDateTime extends \DateTime
{
    public function addDays($days)
    {
        $interval = new \DateInterval("P{$days}D");
        return $this->add($interval);
    }
    
    public function subDays($days)
    {
        $interval = new \DateInterval("P{$days}D");
        return $this->sub($interval);
    }
    
    public function subWeek()
    {
        return $this->subDays(7);
    }
    
    public function startOfMonth()
    {
        return new self($this->format('Y-m-01'));
    }
    
    public function endOfMonth()
    {
        return new self($this->format('Y-m-t'));
    }
    
    public function startOfWeek()
    {
        $dayOfWeek = (int)$this->format('w');
        $startOfWeek = $dayOfWeek === 0 ? 6 : $dayOfWeek - 1;
        return $this->subDays($startOfWeek);
    }
    
    public function endOfWeek()
    {
        $dayOfWeek = (int)$this->format('w');
        $endOfWeek = $dayOfWeek === 0 ? 0 : 7 - $dayOfWeek;
        return $this->addDays($endOfWeek);
    }
    
    public function format(string $format): string
    {
        return parent::format($format);
    }
    
    public function addHours($hours)
    {
        $interval = new \DateInterval("PT{$hours}H");
        return $this->add($interval);
    }
    
    public function subHours($hours)
    {
        $interval = new \DateInterval("PT{$hours}H");
        return $this->sub($interval);
    }
    
    public function subMinutes($minutes)
    {
        $interval = new \DateInterval("PT{$minutes}M");
        return $this->sub($interval);
    }
    
    public function addMinutes($minutes)
    {
        $interval = new \DateInterval("PT{$minutes}M");
        return $this->add($interval);
    }
    
    public function addMonths($months)
    {
        $interval = new \DateInterval("P{$months}M");
        return $this->add($interval);
    }
    
    public function subMonths($months)
    {
        $interval = new \DateInterval("P{$months}M");
        return $this->sub($interval);
    }
    
    public function addMonth()
    {
        return $this->addMonths(1);
    }
    
    public function subMonth()
    {
        return $this->subMonths(1);
    }
    
    public function subYear()
    {
        $interval = new \DateInterval("P1Y");
        return $this->sub($interval);
    }
    
    public function addYear()
    {
        $interval = new \DateInterval("P1Y");
        return $this->add($interval);
    }
    
    public function toISOString()
    {
        return $this->format('c');
    }
    
    public function __toString()
    {
        return $this->format('Y-m-d H:i:s');
    }
}

// Override now() function to return Carbon instance
if (!function_exists('now')) {
    function now() {
        return new CarbonDateTime();
    }
}

// Define Laravel Collection class
if (!class_exists('Illuminate\Support\Collection')) {
    class_alias('CollectionClass', 'Illuminate\Support\Collection');
}

class CollectionClass implements \ArrayAccess, \Countable, \IteratorAggregate
{
    private $items = [];
    
    public function __construct($items = [])
    {
        $this->items = is_array($items) ? $items : [];
    }
    
    public function get($key, $default = null)
    {
        return $this->items[$key] ?? $default;
    }
    
    public function sum($key = null)
    {
        if ($key === null) {
            return array_sum($this->items);
        }
        
        $total = 0;
        foreach ($this->items as $item) {
            if (is_array($item) && isset($item[$key])) {
                $total += $item[$key];
            } elseif (is_object($item) && isset($item->$key)) {
                $total += $item->$key;
            }
        }
        return $total;
    }
    
    public function avg($key = null)
    {
        $count = $this->count();
        return $count > 0 ? $this->sum($key) / $count : 0;
    }
    
    public function count(): int
    {
        return count($this->items);
    }
    
    public function where($key, $operator, $value = null)
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $filtered = [];
        foreach ($this->items as $item) {
            $itemValue = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
            
            switch ($operator) {
                case '=':
                case '==':
                    if ($itemValue == $value) $filtered[] = $item;
                    break;
                case '===':
                    if ($itemValue === $value) $filtered[] = $item;
                    break;
                case '!=':
                case '<>':
                    if ($itemValue != $value) $filtered[] = $item;
                    break;
                case '>':
                    if ($itemValue > $value) $filtered[] = $item;
                    break;
                case '<':
                    if ($itemValue < $value) $filtered[] = $item;
                    break;
                case '>=':
                    if ($itemValue >= $value) $filtered[] = $item;
                    break;
                case '<=':
                    if ($itemValue <= $value) $filtered[] = $item;
                    break;
            }
        }
        
        return new self($filtered);
    }
    
    public function whereIn($key, $values)
    {
        $filtered = [];
        foreach ($this->items as $item) {
            $itemValue = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
            if (in_array($itemValue, $values)) {
                $filtered[] = $item;
            }
        }
        return new self($filtered);
    }
    
    public function pluck($key)
    {
        $result = [];
        foreach ($this->items as $item) {
            $result[] = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
        }
        return new self($result);
    }
    
    public function map($callback)
    {
        return new self(array_map($callback, $this->items));
    }
    
    public function filter($callback)
    {
        return new self(array_filter($this->items, $callback));
    }
    
    public function sort()
    {
        sort($this->items);
        return $this;
    }
    
    public function reverse()
    {
        return new self(array_reverse($this->items));
    }
    
    public function values()
    {
        return new self(array_values($this->items));
    }
    
    public function keyBy($key)
    {
        $result = [];
        foreach ($this->items as $item) {
            $itemValue = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
            $result[$itemValue] = $item;
        }
        return new self($result);
    }
    
    public function countBy()
    {
        $counts = [];
        foreach ($this->items as $item) {
            $key = is_array($item) ? $item : (string)$item;
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        return new self($counts);
    }
    
    public function take($limit)
    {
        return new self(array_slice($this->items, 0, $limit));
    }
    
    public function skip($offset)
    {
        return new self(array_slice($this->items, $offset));
    }
    
    public function first()
    {
        return $this->items[0] ?? null;
    }
    
    public function last()
    {
        $count = count($this->items);
        return $count > 0 ? $this->items[$count - 1] : null;
    }
    
    public function min($key = null)
    {
        if ($key === null) {
            return min($this->items);
        }
        
        $values = [];
        foreach ($this->items as $item) {
            $values[] = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
        }
        return min($values);
    }
    
    public function max($key = null)
    {
        if ($key === null) {
            return max($this->items);
        }
        
        $values = [];
        foreach ($this->items as $item) {
            $values[] = is_array($item) ? ($item[$key] ?? null) : ($item->$key ?? null);
        }
        return max($values);
    }
    
    public function toArray()
    {
        return $this->items;
    }
    
    // ArrayAccess interface
    public function offsetExists($offset): bool
    {
        return isset($this->items[$offset]);
    }
    
    public function offsetGet($offset): mixed
    {
        return $this->items[$offset] ?? null;
    }
    
    public function offsetSet($offset, $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }
    
    public function offsetUnset($offset): void
    {
        unset($this->items[$offset]);
    }
    
    // IteratorAggregate interface
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }
}

// Define Laravel Model base class
if (!class_exists('Illuminate\Database\Eloquent\Model')) {
    class_alias('ModelBase', 'Illuminate\Database\Eloquent\Model');
}

abstract class ModelBase
{
    protected static $dbConnection = null;
    public $id;
    public $balance;
    public $amount;
    public $transaction_id;
    public $type;
    public $is_admin;
    public $admin_role;
    public $status;
    
    public function __construct($attributes = [])
    {
        foreach ($attributes as $key => $value) {
            $this->$key = $value;
        }
        
        // Ensure essential properties exist
        if (!isset($this->id)) {
            $this->id = rand(1, 1000);
        }
        if (!isset($this->balance)) {
            $this->balance = rand(1000, 10000);
        }
        if (!isset($this->amount)) {
            $this->amount = rand(100, 1000);
        }
        if (!isset($this->transaction_id)) {
            $this->transaction_id = 'TXN' . rand(100000, 999999);
        }
        if (!isset($this->type)) {
            $this->type = 'deposit';
        }
        if (!isset($this->is_admin)) {
            $this->is_admin = false;
        }
        if (!isset($this->admin_role)) {
            $this->admin_role = 'user';
        }
        if (!isset($this->status)) {
            $this->status = 'active';
        }
    }
    
    public static function create($attributes)
    {
        // This is a simplified version - in real implementation would use database
        $instance = new static();
        foreach ($attributes as $key => $value) {
            $instance->$key = $value;
        }
        return $instance;
    }
    
    public static function where($column, $operator = null, $value = null)
    {
        return new QueryBuilder(static::class, $column, $operator, $value);
    }
    
    public static function find($id)
    {
        // Simplified implementation
        return null;
    }
    
    public static function truncate()
    {
        return true; // Simplified implementation
    }
    
    public static function pluck($column)
    {
        return new CollectionClass([]); // Simplified implementation
    }
    
    public static function count()
    {
        return 0; // Simplified implementation
    }
    
    public static function min($column)
    {
        return 0; // Simplified implementation
    }
    
    public static function max($column)
    {
        return 0; // Simplified implementation
    }
    
    public static function sum($column)
    {
        return 0; // Simplified implementation
    }
    
    public static function avg($column)
    {
        return 0; // Simplified implementation
    }
    
    public static function insert($data)
    {
        return true; // Simplified implementation
    }
    
    public static function insertGetId($data)
    {
        return 1; // Simplified implementation
    }
    
    public function update($attributes)
    {
        foreach ($attributes as $key => $value) {
            $this->$key = $value;
        }
        return true;
    }
    
    public static function delete()
    {
        return true; // Simplified implementation
    }
    
    public static function destroy($ids)
    {
        return true; // Simplified implementation
    }
    
    public static function restore()
    {
        return true; // Simplified implementation
    }
    
    public static function forceDelete()
    {
        return true; // Simplified implementation
    }
    
    public static function withTrashed()
    {
        return new QueryBuilder(static::class);
    }
    
    public static function onlyTrashed()
    {
        return new QueryBuilder(static::class);
    }
    
    public static function withoutTrashed()
    {
        return new QueryBuilder(static::class);
    }
    
    public function save()
    {
        return true; // Simplified implementation
    }
    
    public function fresh()
    {
        return $this; // Simplified implementation
    }
}

// Define Laravel DB facade
if (!class_exists('Illuminate\Support\Facades\DB')) {
    class_alias('DBFacade', 'Illuminate\Support\Facades\DB');
}

class DBFacade
{
    public static function raw($expression)
    {
        return $expression; // Simplified implementation
    }
    
    public static function table($table)
    {
        return new QueryBuilder($table);
    }
    
    public static function select($query, $bindings = [])
    {
        return []; // Simplified implementation
    }
    
    public static function insert($query, $bindings = [])
    {
        return true; // Simplified implementation
    }
    
    public static function delete($query, $bindings = [])
    {
        return true; // Simplified implementation
    }
    
    public static function statement($query, $bindings = [])
    {
        return true; // Simplified implementation
    }
    
    public static function unprepared($query)
    {
        return true; // Simplified implementation
    }
    
    public static function transaction($callback)
    {
        return $callback(); // Simplified implementation
    }
    
    public static function beginTransaction()
    {
        return true; // Simplified implementation
    }
    
    public static function commit()
    {
        return true; // Simplified implementation
    }
    
    public static function rollback()
    {
        return true; // Simplified implementation
    }
    
    public static function transactionLevel()
    {
        return 0; // Simplified implementation
    }
    
    public static function pretend($callback)
    {
        return []; // Simplified implementation
    }
    
    public static function getSchemaBuilder()
    {
        return new class {
            public function hasTable($table) { return true; }
            public function hasColumn($table, $column) { return true; }
            public function createTable($table, $callback) { return true; }
            public function dropTable($table) { return true; }
            public function renameTable($from, $to) { return true; }
        };
    }
    
    public static function getQueryGrammar()
    {
        return new class {
            public function compileSelect($query) { return 'SELECT * FROM table'; }
            public function compileInsert($query, $values) { return 'INSERT INTO table VALUES (...)'; }
            public function compileUpdate($query, $values) { return 'UPDATE table SET ...'; }
            public function compileDelete($query) { return 'DELETE FROM table'; }
        };
    }
    
    public static function getPostProcessor()
    {
        return new class {
            public function processSelect($query, $results) { return $results; }
            public function processInsert($query, $results) { return $results; }
            public function processUpdate($query, $results) { return $results; }
        };
    }
    
    public static function getConnection($name = null)
    {
        return new class {
            public function select($query, $bindings = []) { return []; }
            public function insert($query, $bindings = []) { return true; }
            public function update($query, $bindings = []) { return true; }
            public function delete($query, $bindings = []) { return true; }
            public function statement($query, $bindings = []) { return true; }
            public function beginTransaction() { return true; }
            public function commit() { return true; }
            public function rollback() { return true; }
            public function transaction($callback) { return $callback(); }
            public function getDatabaseName() { return 'test_database'; }
            public function getTablePrefix() { return ''; }
            public function setTablePrefix($prefix) { return $this; }
        };
    }
    
    public static function setConnection($name)
    {
        // Simplified implementation
    }
    
    public static function getDefaultConnection()
    {
        return 'default'; // Simplified implementation
    }
    
    public static function setDefaultConnection($name)
    {
        // Simplified implementation
    }
    
    public static function extend($name, $resolver)
    {
        // Simplified implementation
    }
    
    public static function getConnections()
    {
        return []; // Simplified implementation
    }
    
    public static function disconnect($name = null)
    {
        // Simplified implementation
    }
    
    public static function reconnect($name = null)
    {
        // Simplified implementation
    }
    
    public static function reconnectIfMissingConnection($name)
    {
        // Simplified implementation
    }
    
    public static function getQueryLog()
    {
        return []; // Simplified implementation
    }
    
    public static function flushQueryLog()
    {
        // Simplified implementation
    }
    
    public static function enableQueryLog()
    {
        // Simplified implementation
    }
    
    public static function disableQueryLog()
    {
        // Simplified implementation
    }
    
    public static function logging()
    {
        return false; // Simplified implementation
    }
    
    public static function listen($callback)
    {
        // Simplified implementation
    }
}

// Define Query Builder
class QueryBuilder
{
    private $modelClass;
    private $wheres = [];
    private $orders = [];
    private $limit = null;
    private $offset = null;
    
    public function __construct($modelClass, $column = null, $operator = null, $value = null)
    {
        $this->modelClass = $modelClass;
        
        if ($column !== null) {
            $this->wheres[] = [$column, $operator ?? '=', $value];
        }
    }
    
    public function where($column, $operator = null, $value = null)
    {
        $this->wheres[] = [$column, $operator ?? '=', $value];
        return $this;
    }
    
    public function whereIn($column, $values)
    {
        $this->wheres[] = [$column, 'IN', $values];
        return $this;
    }
    
    public function whereBetween($column, $values)
    {
        $this->wheres[] = [$column, 'BETWEEN', $values];
        return $this;
    }
    
    public function whereDate($column, $operator, $value = null)
    {
        $this->wheres[] = [$column, 'DATE', $operator, $value];
        return $this;
    }
    
    public function whereMonth($column, $value)
    {
        $this->wheres[] = [$column, 'MONTH', $value];
        return $this;
    }
    
    public function whereYear($column, $value)
    {
        $this->wheres[] = [$column, 'YEAR', $value];
        return $this;
    }
    
    public function whereJsonContains($column, $value)
    {
        $this->wheres[] = [$column, 'JSON_CONTAINS', $value];
        return $this;
    }
    
    public function orderBy($column, $direction = 'asc')
    {
        $this->orders[] = [$column, $direction];
        return $this;
    }
    
    public function latest($column = 'created_at')
    {
        return $this->orderBy($column, 'desc');
    }
    
    public function oldest($column = 'created_at')
    {
        return $this->orderBy($column, 'asc');
    }
    
    public function limit($limit)
    {
        $this->limit = $limit;
        return $this;
    }
    
    public function take($limit)
    {
        return $this->limit($limit);
    }
    
    public function skip($offset)
    {
        $this->offset = $offset;
        return $this;
    }
    
    public function with($relations)
    {
        // Simplified implementation - just return self
        return $this;
    }
    
    public function whereHas($relation, $callback = null)
    {
        // Simplified implementation - just return self
        return $this;
    }
    
    public function selectRaw($expression)
    {
        // Simplified implementation - just return self
        return $this;
    }
    
    public function groupBy($column)
    {
        // Simplified implementation - just return self
        return $this;
    }
    
    public function truncate()
    {
        // Simplified implementation - just return true
        return true;
    }
    
    public function get()
    {
        // Return empty collection for testing purposes
        return new CollectionClass([]);
    }
    
    public function first()
    {
        // Create a mock instance
        $instance = new $this->modelClass();
        $instance->id = rand(1, 1000);
        return $instance;
    }
    
    public function paginate($perPage = 15, $columns = ['*'], $pageName = 'page', $page = null)
    {
        return new CollectionClass([]); // Simplified implementation
    }
    
    public function delete()
    {
        return true; // Simplified implementation
    }
    
    public function count()
    {
        return 0; // Simplified implementation
    }
    
    public function sum($column)
    {
        return 0; // Simplified implementation
    }
    
    public function avg($column)
    {
        return 0; // Simplified implementation
    }
    
    public function min($column)
    {
        return 0; // Simplified implementation
    }
    
    public function max($column)
    {
        return 0; // Simplified implementation
    }
    
    public function pluck($column)
    {
        return new CollectionClass([]);
    }
    
    public function exists()
    {
        return false; // Simplified implementation
    }
    
    public static function whereNotNull($column)
    {
        return new QueryBuilder(static::class, $column, 'NOT_NULL');
    }
    
    public static function whereNull($column)
    {
        return new QueryBuilder(static::class, $column, 'NULL');
    }
    
    public static function find($id)
    {
        // Create a mock instance with ID
        $instance = new static(['id' => $id]);
        return $instance;
    }
}

// Define User model if not available
if (!class_exists('App\Models\User')) {
    class_alias('UserModel', 'App\Models\User');
}

class UserModel extends ModelBase
{
    protected $table = 'users';
    
    protected $fillable = [
        'name', 'email', 'username', 'password', 'email_verified_at', 'is_admin', 'admin_role', 'status'
    ];
    
    protected $hidden = [
        'password'
    ];
    
    // Define properties to avoid lint errors
    public $name;
    public $email;
    public $username;
    public $password;
    public $email_verified_at;
    public $is_admin;
    public $admin_role;
    public $status;
    
    public function accounts()
    {
        return new CollectionClass([]);
    }
}

// Define PendingRegistration model if not available
if (!class_exists('App\Models\PendingRegistration')) {
    class_alias('PendingRegistrationModel', 'App\Models\PendingRegistration');
}

class PendingRegistrationModel extends ModelBase
{
    protected $table = 'pending_registrations';
    
    protected $fillable = [
        'email', 'first_name', 'last_name', 'phone', 'date_of_birth', 'gender',
        'address', 'city', 'zip_code', 'occupation', 'monthly_income', 'initial_deposit',
        'password_hash', 'verification_token', 'expires_at', 'verified_at'
    ];
    
    // Define properties to avoid lint errors
    public $email;
    public $first_name;
    public $last_name;
    public $phone;
    public $date_of_birth;
    public $gender;
    public $address;
    public $city;
    public $zip_code;
    public $occupation;
    public $monthly_income;
    public $initial_deposit;
    public $password_hash;
    public $verification_token;
    public $expires_at;
    public $verified_at;
    
    public function isExpired()
    {
        return $this->expires_at < now();
    }
}
