<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        // Cargar configuraciones de tienda desde la tabla settings
        $storeSettings = [
            'store_name' => Setting::get('company_name', 'Style'),
            'store_email' => Setting::get('store_email', ''),
            'store_phone' => Setting::get('store_phone', ''),
            'store_address' => Setting::get('store_address', ''),
            'store_description' => Setting::get('store_description', ''),
        ];

        // Cargar configuraciones de comprobante desde la tabla settings
        $receiptSettings = [
            'receipt_business_name' => Setting::get('receipt_business_name', 'Style'),
            'receipt_tax_id' => Setting::get('receipt_tax_id', ''),
            'receipt_address' => Setting::get('receipt_address', ''),
            'receipt_phone' => Setting::get('receipt_phone', ''),
            'receipt_email' => Setting::get('receipt_email', ''),
            'receipt_footer' => Setting::get('receipt_footer', 'Gracias por tu compra. ¡Esperamos verte nuevamente!'),
        ];

        // Cargar metas de ingresos desde la tabla settings
        $incomeTargetSettings = [
            'income_target_day' => Setting::get('income_target_day', ''),
            'income_target_week' => Setting::get('income_target_week', ''),
            'income_target_month' => Setting::get('income_target_month', ''),
            'income_target_year' => Setting::get('income_target_year', ''),
        ];

        // Cargar roles para el modal de usuarios
        $roles = Role::where('name', '!=', 'SERVICE')->orderBy('name')->get(['id', 'name', 'description']);

        return view('settings.index', compact('storeSettings', 'receiptSettings', 'incomeTargetSettings', 'roles'));
    }

    public function updateStoreSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'store_email' => 'nullable|email:rfc|max:150',
            'store_phone' => 'nullable|digits:9',
            'store_address' => 'nullable|string|max:500',
            'store_description' => 'nullable|string|max:1000',
        ], [
            'store_email.email' => 'Ingresa un correo electrónico válido.',
            'store_phone.digits' => 'El teléfono debe tener exactamente 9 dígitos.',
        ]);

        Setting::set('company_name', $validated['store_name'], 'Nombre de la tienda');
        Setting::set('store_email', $validated['store_email'] ?? '', 'Correo de contacto de la tienda');
        Setting::set('store_phone', $validated['store_phone'] ?? '', 'Teléfono de la tienda');
        Setting::set('store_address', $validated['store_address'] ?? '', 'Dirección de la tienda');
        Setting::set('store_description', $validated['store_description'] ?? '', 'Descripción de la tienda');

        return response()->json([
            'success' => true,
            'message' => 'Configuración de tienda actualizada correctamente',
        ]);
    }

    public function updateReceiptSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receipt_business_name' => 'required|string|max:255',
            'receipt_tax_id' => 'nullable|string|max:50',
            'receipt_address' => 'nullable|string|max:500',
            'receipt_phone' => 'nullable|digits:9',
            'receipt_email' => 'nullable|email:rfc|max:150',
            'receipt_footer' => 'nullable|string|max:500',
        ], [
            'receipt_phone.digits' => 'El teléfono debe tener exactamente 9 dígitos.',
            'receipt_email.email' => 'Ingresa un correo electrónico válido.',
        ]);

        Setting::set('receipt_business_name', $validated['receipt_business_name'], 'Nombre comercial para comprobantes');
        Setting::set('receipt_tax_id', $validated['receipt_tax_id'] ?? '', 'RUC/Identificación fiscal');
        Setting::set('receipt_address', $validated['receipt_address'] ?? '', 'Dirección del negocio para comprobantes');
        Setting::set('receipt_phone', $validated['receipt_phone'] ?? '', 'Teléfono para comprobantes');
        Setting::set('receipt_email', $validated['receipt_email'] ?? '', 'Correo para comprobantes');
        Setting::set('receipt_footer', $validated['receipt_footer'] ?? '', 'Mensaje al final del comprobante');

        return response()->json([
            'success' => true,
            'message' => 'Configuración de comprobante actualizada correctamente',
        ]);
    }

    public function updateIncomeTargetSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'income_target_day' => 'nullable|numeric|min:0|max:999999999.99|regex:/^\d+(\.\d{1,2})?$/',
            'income_target_week' => 'nullable|numeric|min:0|max:999999999.99|regex:/^\d+(\.\d{1,2})?$/',
            'income_target_month' => 'nullable|numeric|min:0|max:999999999.99|regex:/^\d+(\.\d{1,2})?$/',
            'income_target_year' => 'nullable|numeric|min:0|max:999999999.99|regex:/^\d+(\.\d{1,2})?$/',
        ]);

        Setting::set('income_target_day', $validated['income_target_day'] ?? '', 'Meta de ingresos diaria');
        Setting::set('income_target_week', $validated['income_target_week'] ?? '', 'Meta de ingresos semanal');
        Setting::set('income_target_month', $validated['income_target_month'] ?? '', 'Meta de ingresos mensual');
        Setting::set('income_target_year', $validated['income_target_year'] ?? '', 'Meta de ingresos anual');

        return response()->json([
            'success' => true,
            'message' => 'Metas de ingresos actualizadas correctamente',
        ]);
    }
}
