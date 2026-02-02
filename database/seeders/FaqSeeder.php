<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * Crear preguntas frecuentes de prueba
     */
    public function run(): void
    {
        // Obtener primer usuario admin (o crear uno si no existe)
        $admin = User::where('role', 'admin')->first();
        
        if (!$admin) {
            $admin = User::create([
                'name' => 'Administrador',
                'email' => 'admin@actea.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        // FAQs de Registro
        Faq::create([
            'question' => '¿Cómo puedo registrarme en la plataforma ACTEA?',
            'question_en' => 'How can I register on the ACTEA platform?',
            'answer' => '<p>Para registrarte en ACTEA, sigue estos pasos:</p><ol><li>Haz clic en el botón "Registrarse" en la página principal</li><li>Completa el formulario con tus datos personales</li><li>Verifica tu correo electrónico</li><li>¡Listo! Ya puedes acceder a todos los servicios</li></ol>',
            'answer_en' => '<p>To register on ACTEA, follow these steps:</p><ol><li>Click the "Register" button on the main page</li><li>Fill out the form with your personal information</li><li>Verify your email address</li><li>Done! You can now access all services</li></ol>',
            'category' => 'Registro',
            'category_en' => 'Registration',
            'category_order' => 1,
            'question_order' => 1,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        Faq::create([
            'question' => '¿Qué requisitos necesito para crear una cuenta?',
            'question_en' => 'What requirements do I need to create an account?',
            'answer' => '<p>Para crear una cuenta en ACTEA necesitas:</p><ul><li>Tener al menos 18 años de edad</li><li>Un correo electrónico válido</li><li>Aceptar nuestros términos y condiciones</li><li>Completar el proceso de verificación de identidad</li></ul>',
            'answer_en' => '<p>To create an account on ACTEA you need:</p><ul><li>Be at least 18 years old</li><li>A valid email address</li><li>Accept our terms and conditions</li><li>Complete the identity verification process</li></ul>',
            'category' => 'Registro',
            'category_en' => 'Registration',
            'category_order' => 1,
            'question_order' => 2,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        // FAQs de Servicios
        Faq::create([
            'question' => '¿Qué servicios ofrece ACTEA?',
            'question_en' => 'What services does ACTEA offer?',
            'answer' => '<p>ACTEA ofrece una amplia gama de servicios para empresas y profesionales:</p><ul><li><strong>Asesoría empresarial</strong>: Consultoría estratégica y operativa</li><li><strong>Capacitación</strong>: Programas de formación especializados</li><li><strong>Networking</strong>: Eventos y conexiones profesionales</li><li><strong>Recursos digitales</strong>: Herramientas y materiales descargables</li></ul>',
            'answer_en' => '<p>ACTEA offers a wide range of services for businesses and professionals:</p><ul><li><strong>Business consulting</strong>: Strategic and operational consulting</li><li><strong>Training</strong>: Specialized training programs</li><li><strong>Networking</strong>: Professional events and connections</li><li><strong>Digital resources</strong>: Downloadable tools and materials</li></ul>',
            'category' => 'Servicios',
            'category_en' => 'Services',
            'category_order' => 2,
            'question_order' => 1,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        Faq::create([
            'question' => '¿Los servicios tienen algún costo?',
            'answer' => '<p>ACTEA cuenta con diferentes modalidades:</p><ul><li><strong>Servicios gratuitos</strong>: Acceso a contenido básico y eventos públicos</li><li><strong>Membresía básica</strong>: $50 USD/mes con beneficios adicionales</li><li><strong>Membresía premium</strong>: $100 USD/mes con acceso completo</li></ul><p>Consulta nuestra página de <a href="/planes">planes y precios</a> para más detalles.</p>',
            'category' => 'Servicios',
            'category_order' => 2,
            'question_order' => 2,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        // FAQs de Soporte
        Faq::create([
            'question' => '¿Cómo puedo contactar al soporte técnico?',
            'answer' => '<p>Puedes contactarnos a través de varios canales:</p><ul><li><strong>Email</strong>: soporte@actea.com (respuesta en 24 horas)</li><li><strong>Chat en vivo</strong>: Disponible de lunes a viernes, 9:00 - 18:00</li><li><strong>WhatsApp</strong>: +1 (555) 123-4567</li><li><strong>Formulario de contacto</strong>: En nuestra sección de ayuda</li></ul>',
            'category' => 'Soporte',
            'category_order' => 3,
            'question_order' => 1,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        Faq::create([
            'question' => '¿Qué hago si olvidé mi contraseña?',
            'answer' => '<p>Si olvidaste tu contraseña, sigue estos pasos:</p><ol><li>Haz clic en "Olvidé mi contraseña" en la página de inicio de sesión</li><li>Ingresa tu correo electrónico registrado</li><li>Revisa tu bandeja de entrada (y spam) para el correo de recuperación</li><li>Haz clic en el enlace del correo para crear una nueva contraseña</li><li>Ingresa y confirma tu nueva contraseña</li></ol><p>Si no recibes el correo en 5 minutos, contacta a soporte técnico.</p>',
            'category' => 'Soporte',
            'category_order' => 3,
            'question_order' => 2,
            'status' => 'publicado',
            'user_id' => $admin->id,
        ]);

        // FAQs de Pagos (una pendiente y una borrador para pruebas)
        Faq::create([
            'question' => '¿Qué métodos de pago aceptan?',
            'answer' => '<p>Aceptamos los siguientes métodos de pago:</p><ul><li>Tarjetas de crédito y débito (Visa, Mastercard, American Express)</li><li>PayPal</li><li>Transferencia bancaria</li><li>Criptomonedas (Bitcoin, Ethereum)</li></ul>',
            'category' => 'Pagos',
            'category_order' => 4,
            'question_order' => 1,
            'status' => 'pendiente',
            'user_id' => $admin->id,
        ]);

        Faq::create([
            'question' => '¿Puedo solicitar una factura?',
            'answer' => '<p>Sí, todas las transacciones generan automáticamente una factura electrónica que se envía a tu correo.</p>',
            'category' => 'Pagos',
            'category_order' => 4,
            'question_order' => 2,
            'status' => 'borrador',
            'user_id' => $admin->id,
        ]);

        $this->command->info('✅ Se crearon 8 preguntas frecuentes de prueba');
        $this->command->info('   - 6 publicadas (para ordenamiento)');
        $this->command->info('   - 1 pendiente');
        $this->command->info('   - 1 borrador');
    }
}
