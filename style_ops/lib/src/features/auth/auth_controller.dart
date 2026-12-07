import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/models/models.dart';
import '../../core/network/api_client.dart';
import '../../core/network/api_exception.dart';
import '../../core/network/api_repository.dart';

final authControllerProvider = AsyncNotifierProvider<AuthController, AppUser?>(
  AuthController.new,
);

class AuthController extends AsyncNotifier<AppUser?> {
  @override
  Future<AppUser?> build() async {
    final storage = ref.read(tokenStorageProvider);
    final token = await storage.readToken();

    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final user = await ref.read(apiRepositoryProvider).me();
      await storage.saveUserJson(jsonEncode(user.toJson()));
      return user;
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await storage.clear();
      }
      return null;
    } catch (_) {
      return null;
    }
  }

  Future<void> login({required String login, required String password}) async {
    state = const AsyncLoading<AppUser?>().copyWithPrevious(state);
    final storage = ref.read(tokenStorageProvider);

    try {
      final result = await ref
          .read(apiRepositoryProvider)
          .login(login: login.trim(), password: password);
      await storage.saveToken(result.token);
      await storage.saveUserJson(jsonEncode(result.user.toJson()));
      state = AsyncData(result.user);
    } catch (error, stackTrace) {
      state = AsyncError(error, stackTrace);
    }
  }

  Future<void> logout() async {
    try {
      await ref.read(apiRepositoryProvider).logout();
    } catch (_) {}

    await ref.read(tokenStorageProvider).clear();
    state = const AsyncData(null);
  }
}
