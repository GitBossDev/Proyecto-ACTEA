<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // #region agent log
        file_put_contents('c:\Users\Fernando\Desktop\laragon\www\actea\.cursor\debug.log', json_encode(['location'=>'DatabaseSeeder.php:17','message'=>'DatabaseSeeder iniciado','data'=>['users_table_exists'=>\Schema::hasTable('users'),'rutas_table_exists'=>\Schema::hasTable('rutas'),'trails_table_exists'=>\Schema::hasTable('trails')],'timestamp'=>round(microtime(true)*1000),'sessionId'=>'debug-session','hypothesisId'=>'H1,H2']).PHP_EOL, FILE_APPEND);
        // #endregion
        
        User::factory()->create([
            'name' => 'Usuario Prueba',
            'email' => 'prueba@example.com',
        ]);

        // #region agent log
        file_put_contents('c:\Users\Fernando\Desktop\laragon\www\actea\.cursor\debug.log', json_encode(['location'=>'DatabaseSeeder.php:24','message'=>'Usuario creado, antes de llamar RutaSeeder','data'=>['user_count'=>User::count(),'factory_class'=>get_class(User::factory())],'timestamp'=>round(microtime(true)*1000),'sessionId'=>'debug-session','hypothesisId'=>'H5']).PHP_EOL, FILE_APPEND);
        // #endregion
        
        $this->call([
            RutaSeeder::class,
        ]);
        
        // #region agent log
        file_put_contents('c:\Users\Fernando\Desktop\laragon\www\actea\.cursor\debug.log', json_encode(['location'=>'DatabaseSeeder.php:33','message'=>'DatabaseSeeder completado','data'=>['users'=>User::count(),'rutas'=>\App\Models\Ruta::count()],'timestamp'=>round(microtime(true)*1000),'sessionId'=>'debug-session','hypothesisId'=>'H1,H3']).PHP_EOL, FILE_APPEND);
        // #endregion
    }
}
