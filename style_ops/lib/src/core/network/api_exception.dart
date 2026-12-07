import 'package:dio/dio.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  factory ApiException.fromDio(DioException error) {
    final response = error.response;
    final data = response?.data;

    if (data is Map) {
      final message = data['message'];
      final errors = data['errors'];

      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) {
          return ApiException(
            first.first.toString(),
            statusCode: response?.statusCode,
          );
        }
      }

      if (message is String && message.isNotEmpty) {
        return ApiException(message, statusCode: response?.statusCode);
      }
    }

    if (error.type == DioExceptionType.connectionError ||
        error.type == DioExceptionType.connectionTimeout) {
      return ApiException('No se pudo conectar con el servidor.');
    }

    if (error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.sendTimeout) {
      return ApiException('El servidor tardó demasiado en responder.');
    }

    return ApiException(
      'Ocurrió un error inesperado. Inténtalo nuevamente.',
      statusCode: response?.statusCode,
    );
  }

  @override
  String toString() => message;
}
