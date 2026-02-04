<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;

echo "=== CREAR USUARIO ADMIN ===\n\n";

try {
    // Verificar si ya existe un admin
    $existingAdmin = User::where('email', 'admin@actea.com')->first();
    
    if ($existingAdmin) {
        echo "⚠️  Usuario admin ya existe. Actualizando...\n";
        $existingAdmin->name = 'Admin';
        $existingAdmin->password = bcrypt('Actea@2026');
        $existingAdmin->role = 'admin';
        $existingAdmin->is_active = true;
        $existingAdmin->save();
        echo "✅ Usuario admin actualizado\n\n";
    } else {
        echo "Creando nuevo usuario admin...\n";
        $user = new User();
        $user->name = 'Admin';
        $user->email = 'admin@actea.com';
        $user->password = bcrypt('Actea@2026');
        $user->role = 'admin';
        $user->is_active = true;
        $user->save();
        echo "✅ Usuario admin creado exitosamente\n\n";
    }
    
    echo "Credenciales:\n";
    echo "  Email: admin@actea.com\n";
    echo "  Password: Actea@2026\n";
    echo "  Rol: admin\n\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}
