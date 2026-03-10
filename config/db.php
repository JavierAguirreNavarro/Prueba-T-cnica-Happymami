<?php

/**
 * Clase para manejar la conexión a la base de datos usando el patrón Singleton
 * Elegí Singleton porque solo necesitamos UNA conexión durante toda la ejecución
 * y esto evita crear múltiples conexiones innecesarias que consumen recursos
 */
class ConexionDB 
{
    private static ?self $instancia = null;
    private ?PDO $conexion = null;
    
    // Aquí centralizo toda la configuración para que sea fácil cambiarla
    // En producción esto debería estar en variables de entorno, no hard-codeado
    private const CONFIGURACION = [
        'host' => 'localhost',
        'db' => 'happymami_db',
        'user' => 'root',
        'pass' => '',  // XAMPP por defecto no tiene contraseña
        'charset' => 'utf8mb4'  // UTF-8 completo, necesario para emojis y caracteres especiales
    ];
    
    // Constructor privado: nadie puede hacer "new ConexionDB()" desde fuera
    // Solo se puede obtener la instancia a través de obtenerInstancia()
    private function __construct() 
    {
        $dsn = sprintf(
            "mysql:host=%s;dbname=%s;charset=%s",
            self::CONFIGURACION['host'],
            self::CONFIGURACION['db'],
            self::CONFIGURACION['charset']
        );
        
        // Configuración de PDO para mayor seguridad y debuggeo
        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,  // Lanza excepciones en vez de errores silenciosos
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Devuelve arrays asociativos, no numerados
            PDO::ATTR_EMULATE_PREPARES => false  // Preparación real de consultas (más seguro contra SQL injection)
        ];
        
        $this->conexion = new PDO(
            $dsn, 
            self::CONFIGURACION['user'], 
            self::CONFIGURACION['pass'], 
            $opciones
        );
    }
    
    // Este método es la única forma de obtener la instancia
    // El operador ??= crea la instancia solo si no existe (null coalescing assignment)
    public static function obtenerInstancia(): self 
    {
        return self::$instancia ??= new self();
    }
    
    public function obtenerConexion(): PDO 
    {
        return $this->conexion;
    }
    
    // Evito que alguien clone la instancia (rompería el patrón Singleton)
    private function __clone() {}
    
    // Evito que alguien deserialice la instancia (también rompería el Singleton)
    public function __wakeup(): void 
    { 
        throw new Exception("No se puede deserializar un singleton");
    }
}
