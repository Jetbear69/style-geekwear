import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../models/models.dart';
import 'api_client.dart';
import 'api_exception.dart';

final apiRepositoryProvider = Provider<ApiRepository>((ref) {
  return ApiRepository(ref.watch(apiClientProvider));
});

class ApiRepository {
  ApiRepository(this._dio);

  final Dio _dio;

  Future<({String token, AppUser user})> login({
    required String login,
    required String password,
    String deviceName = 'style_ops_android',
  }) async {
    try {
      final response = await _dio.post(
        '/app/login',
        data: {'login': login, 'password': password, 'device_name': deviceName},
      );
      final data = Map<String, dynamic>.from(response.data as Map);
      return (
        token: data['token'] as String,
        user: AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map)),
      );
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<AppUser> me() async {
    final data = await _get('/app/me');
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] as Map));
  }

  Future<void> logout() async {
    try {
      await _dio.post('/app/logout');
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<Summary> summary() async {
    final data = await _get('/app/summary');
    return Summary.fromJson(data);
  }

  Future<SalesResult> sales({String period = 'month', String? search}) async {
    final data = await _get(
      '/app/sales',
      query: {
        'period': period,
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
      },
    );
    return SalesResult.fromJson(data);
  }

  Future<OrdersResult> orders({String? status, String? search}) async {
    final data = await _get(
      '/app/orders',
      query: {
        if (status != null && status.isNotEmpty) 'status': status,
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
      },
    );
    return OrdersResult.fromJson(data);
  }

  Future<OrderDetail> order(int id) async {
    final data = await _get('/app/orders/$id');
    return OrderDetail.fromJson(data);
  }

  Future<void> packOrder(int id) async {
    await _post('/app/orders/$id/pack');
  }

  Future<void> cancelOrder(int id) async {
    await _post('/app/orders/$id/cancel');
  }

  Future<ShipmentsResult> shipments({String? status, String? search}) async {
    final data = await _get(
      '/app/shipments',
      query: {
        if (status != null && status.isNotEmpty) 'status': status,
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
      },
    );
    return ShipmentsResult.fromJson(data);
  }

  Future<ShipmentItem> updateShipment(int id, String status) async {
    try {
      final response = await _dio.patch(
        '/app/shipments/$id',
        data: {'status': status},
      );
      final data = Map<String, dynamic>.from(response.data as Map);
      return ShipmentItem.fromJson(
        Map<String, dynamic>.from(data['shipment'] as Map),
      );
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<StockResult> stock({String? search, String? availability}) async {
    final data = await _get(
      '/app/stock',
      query: {
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
        if (availability != null && availability.isNotEmpty)
          'availability': availability,
      },
    );
    return StockResult.fromJson(data);
  }

  Future<StockProduct> stockProduct(int id) async {
    final data = await _get('/app/stock/$id');
    return StockProduct.fromJson(
      Map<String, dynamic>.from(data['product'] as Map),
    );
  }

  Future<({String reply, String? copyText})> assistantChat({
    required String message,
    required List<Map<String, String>> history,
  }) async {
    try {
      final response = await _dio.post(
        '/app/assistant/chat',
        data: {'message': message, 'history': history},
      );
      final data = Map<String, dynamic>.from(response.data as Map);
      final copy = data['copy_text'] as String?;
      return (
        reply: data['reply'] as String? ?? 'Sin respuesta del asistente.',
        copyText: (copy != null && copy.trim().isNotEmpty) ? copy.trim() : null,
      );
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<Map<String, dynamic>> _get(
    String path, {
    Map<String, dynamic>? query,
  }) async {
    try {
      final response = await _dio.get(path, queryParameters: query);
      return Map<String, dynamic>.from(response.data as Map);
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<void> _post(String path, {Map<String, dynamic>? data}) async {
    try {
      await _dio.post(path, data: data);
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }
}
