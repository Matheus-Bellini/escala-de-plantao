<?php
namespace App\Storage;

/**
 * Cria o armazenamento escolhido em config['armazenamento']['driver'].
 */
class StorageFactory
{
    public static function criar(array $config)
    {
        $driver = isset($config['driver']) ? $config['driver'] : 'auto';

        if ($driver === 'auto') {
            $driver = (extension_loaded('pdo_sqlite') ? 'sqlite' : 'json');
        }

        switch ($driver) {
            case 'json':
                return new JsonStorage($config['json']['pasta']);
            case 'sqlite':
                if (!extension_loaded('pdo_sqlite')) {
                    throw new \RuntimeException('O PHP deste servidor não tem a extensão pdo_sqlite. Use o driver "json" ou "mysql" em config/config.php.');
                }
                return PdoStorage::sqlite($config['sqlite']['arquivo']);
            case 'mysql':
                if (!extension_loaded('pdo_mysql')) {
                    throw new \RuntimeException('O PHP deste servidor não tem a extensão pdo_mysql.');
                }
                return PdoStorage::mysql($config['mysql']);
        }
        throw new \RuntimeException('Driver de armazenamento desconhecido: ' . $driver);
    }
}
