<?php

namespace Database\Seeders;

use App\Models\BusinessInformation;
use Illuminate\Database\Seeder;

class BusinessInformationSeeder extends Seeder
{
    /**
     * Seed fictional business information for demonstration purposes.
     */
    public function run(): void
    {
        $information = [
            'Sobre el negocio' => 'Brayan Development crea páginas web, tiendas en línea, sistemas a medida y asistentes con inteligencia artificial para pequeños y medianos negocios de México.',
            'Horario de atención' => 'Lunes a viernes de 9:00 a 18:00 y sábados de 10:00 a 14:00, hora del centro de México. Domingos y días festivos cerrado. El asistente virtual responde a cualquier hora.',
            'Modalidad y cobertura' => 'Trabajamos 100 % en línea con clientes de todo México. Las reuniones son por videollamada; no hay oficina abierta al público.',
            'Formas de pago' => 'Transferencia bancaria, tarjeta de crédito o débito y depósito en efectivo. El asistente virtual no recibe pagos ni comparte datos bancarios.',
            'Condiciones de pago' => 'Los proyectos se inician con un anticipo del 50 % y el resto se paga contra entrega. En Sistema Web Personalizado se puede dividir en tres pagos según el avance. El mantenimiento se paga al inicio de cada mes y la consultoría, antes de la sesión.',
            'Facturación' => 'Emitimos factura electrónica (CFDI). Los precios del catálogo no incluyen IVA.',
            'Tiempos de entrega aproximados' => 'Catálogo Digital con QR: 3 a 5 días hábiles. Landing Page Profesional: 5 a 7 días hábiles. Sitio Web Empresarial: 2 a 3 semanas. Chatbot Inteligente para WhatsApp: 2 a 4 semanas. Tienda Online: 4 a 6 semanas. Sistema Web Personalizado: desde 8 semanas, según el alcance. Los tiempos son estimados y empiezan a contar al recibir el anticipo y los contenidos del cliente.',
            'Proceso de trabajo' => '1. Platicamos sobre lo que necesitas. 2. Una persona del equipo prepara la propuesta. 3. Se paga el anticipo. 4. Diseño y desarrollo con avances para revisión. 5. Ajustes finales, pago restante y publicación.',
            'Qué necesita entregar el cliente' => 'Logotipo, textos, fotografías, datos de contacto y, si los tiene, ejemplos de sitios que le gusten.',
            'Cambios y revisiones' => 'Los proyectos incluyen dos rondas de cambios sobre el diseño. Los cambios adicionales o funciones nuevas se cotizan por separado.',
            'Garantía' => '30 días después de la entrega para corregir errores sin costo. No cubre funciones nuevas ni cambios hechos por terceros.',
            'Dominio y hosting' => 'No están incluidos en los precios del catálogo. Ayudamos a contratarlos a nombre del cliente, y su costo depende del proveedor.',
            'Propiedad del proyecto' => 'Al liquidar el proyecto, el sitio y sus contenidos son del cliente.',
            'Cómo contratar o hablar con una persona' => 'El cliente puede dejar por este mismo WhatsApp su necesidad y el servicio que le interesa. Una persona del equipo revisa las conversaciones en horario de atención; el asistente puede registrar solicitudes de cita, pero no confirmar fecha, hora ni horarios de respuesta.',
        ];

        foreach ($information as $topic => $content) {
            BusinessInformation::updateOrCreate(
                ['topic' => $topic],
                ['content' => $content]
            );
        }
    }
}
