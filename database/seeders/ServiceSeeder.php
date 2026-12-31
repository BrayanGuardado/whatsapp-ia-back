<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Seed the demo service catalog. Prices are expressed in MXN.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'Landing Page Profesional',
                'price' => 3500,
                'description' => 'Página web de una sola sección principal orientada a presentar un negocio, captar clientes y generar contactos mediante WhatsApp.',
            ],
            [
                'name' => 'Sitio Web Empresarial',
                'price' => 7500,
                'description' => 'Sitio web responsivo con hasta cinco secciones, información empresarial, servicios, formulario de contacto e integración con WhatsApp.',
            ],
            [
                'name' => 'Tienda Online',
                'price' => 15000,
                'description' => 'Plataforma de comercio electrónico con catálogo de productos, carrito de compras, integración de pagos y administración de pedidos.',
            ],
            [
                'name' => 'Sistema Web Personalizado',
                'price' => 25000,
                'description' => 'Desarrollo de una aplicación web a medida para automatizar procesos empresariales, gestionar información y mejorar la operación del negocio. Precio inicial sujeto a cotización.',
            ],
            [
                'name' => 'Catálogo Digital con QR',
                'price' => 1500,
                'description' => 'Catálogo digital accesible mediante un código QR, ideal para restaurantes, comercios y negocios que necesitan mostrar sus productos y precios.',
            ],
            [
                'name' => 'Chatbot Inteligente para WhatsApp',
                'price' => 8000,
                'description' => 'Asistente virtual con inteligencia artificial para responder preguntas frecuentes, proporcionar información comercial y atender clientes automáticamente.',
            ],
            [
                'name' => 'Mantenimiento Web Mensual',
                'price' => 800,
                'description' => 'Servicio mensual de mantenimiento, actualizaciones, correcciones menores, monitoreo y soporte técnico.',
            ],
            [
                'name' => 'Consultoría Tecnológica',
                'price' => 700,
                'description' => 'Sesión de consultoría de una hora para analizar necesidades tecnológicas, recomendar soluciones y definir estrategias de digitalización.',
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],
                [
                    'description' => $service['description'],
                    'price' => $service['price'],
                ]
            );
        }
    }
}
