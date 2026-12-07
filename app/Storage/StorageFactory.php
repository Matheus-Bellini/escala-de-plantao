<?php
namespace App\Storage;

/**
 * Cria o armazenamento configurado em config['armazenamento'].
 */
class StorageFactory
{
    public static function criar(array $config)
    {
        return new JsonStorage($config['pasta']);
    }
}
