import 'dart:async';
import 'dart:convert';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/network/api_repository.dart';

class ChatMessage {
  const ChatMessage({
    required this.role,
    required this.text,
    this.copyText,
    this.isError = false,
  });

  final String role;
  final String text;

  /// Entregable limpio que devuelve el backend (sin tablas ni análisis).
  final String? copyText;

  final bool isError;

  bool get isUser => role == 'user';

  Map<String, dynamic> toJson() => {
    'role': role,
    'text': text,
    if (copyText != null) 'copy_text': copyText,
    if (isError) 'is_error': true,
  };

  factory ChatMessage.fromJson(Map<String, dynamic> json) {
    return ChatMessage(
      role: json['role'] as String? ?? 'assistant',
      text: json['text'] as String? ?? '',
      copyText: json['copy_text'] as String?,
      isError: json['is_error'] as bool? ?? false,
    );
  }
}

/// Conversación guardada en el historial local del dispositivo.
class ChatConversation {
  const ChatConversation({
    required this.id,
    required this.title,
    required this.createdAt,
    required this.messages,
  });

  final String id;
  final String title;
  final DateTime createdAt;
  final List<ChatMessage> messages;

  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
    'created_at': createdAt.toIso8601String(),
    'messages': messages.map((message) => message.toJson()).toList(),
  };

  factory ChatConversation.fromJson(Map<String, dynamic> json) {
    final rawMessages = json['messages'] as List? ?? const [];

    return ChatConversation(
      id: json['id'] as String? ?? '',
      title: json['title'] as String? ?? 'Conversación',
      createdAt:
          DateTime.tryParse(json['created_at'] as String? ?? '') ??
          DateTime.now(),
      messages: rawMessages
          .whereType<Map>()
          .map(
            (message) => ChatMessage.fromJson(
              Map<String, dynamic>.from(message),
            ),
          )
          .toList(),
    );
  }
}

class AssistantState {
  const AssistantState({
    required this.messages,
    this.history = const [],
    this.sending = false,
    this.error,
  });

  final List<ChatMessage> messages;

  /// Conversaciones anteriores, de la más reciente a la más antigua.
  final List<ChatConversation> history;

  final bool sending;
  final String? error;

  AssistantState copyWith({
    List<ChatMessage>? messages,
    List<ChatConversation>? history,
    bool? sending,
    String? error,
    bool clearError = false,
  }) {
    return AssistantState(
      messages: messages ?? this.messages,
      history: history ?? this.history,
      sending: sending ?? this.sending,
      error: clearError ? null : (error ?? this.error),
    );
  }
}

final assistantControllerProvider =
    StateNotifierProvider<AssistantController, AssistantState>((ref) {
      return AssistantController(ref.watch(apiRepositoryProvider));
    });

class AssistantController extends StateNotifier<AssistantState> {
  AssistantController(this._repository)
    : super(const AssistantState(messages: [])) {
    _restoreHistory();
  }

  static const _storageKey = 'styleia_conversations_v1';
  static const _maxConversations = 30;

  final ApiRepository _repository;

  List<ChatConversation> _conversations = [];
  String? _activeId;
  DateTime? _activeCreatedAt;

  Future<void> send(String rawMessage) async {
    final message = rawMessage.trim();
    if (message.isEmpty || state.sending) {
      return;
    }

    final previous = List<ChatMessage>.from(state.messages);
    final history = previous
        .where((item) => !item.isError)
        .toList()
        .reversed
        .take(10)
        .toList()
        .reversed
        .map((item) => {'role': item.role, 'text': item.text})
        .toList();

    _activeId ??= DateTime.now().microsecondsSinceEpoch.toString();
    _activeCreatedAt ??= DateTime.now();

    state = state.copyWith(
      messages: [...previous, ChatMessage(role: 'user', text: message)],
      sending: true,
      clearError: true,
    );
    _syncActiveConversation();

    try {
      final reply = await _repository.assistantChat(
        message: message,
        history: history,
      );
      state = state.copyWith(
        messages: [
          ...state.messages,
          ChatMessage(
            role: 'assistant',
            text: reply.reply,
            copyText: reply.copyText,
          ),
        ],
        sending: false,
        clearError: true,
      );
      _syncActiveConversation();
    } catch (error) {
      state = state.copyWith(sending: false, error: error.toString());
    }
  }

  /// Inicia una conversación nueva. La actual queda guardada en el historial.
  void newConversation() {
    _syncActiveConversation();
    _activeId = null;
    _activeCreatedAt = null;
    state = state.copyWith(
      messages: const [],
      history: List<ChatConversation>.from(_conversations),
      clearError: true,
    );
  }

  /// Recupera una conversación del historial para leerla o continuarla.
  void openConversation(String id) {
    final index = _conversations.indexWhere((item) => item.id == id);
    if (index == -1) {
      return;
    }

    if (state.messages.isNotEmpty && _activeId != id) {
      _syncActiveConversation();
    }

    final conversation = _conversations[index];
    _activeId = conversation.id;
    _activeCreatedAt = conversation.createdAt;
    state = state.copyWith(
      messages: List<ChatMessage>.from(conversation.messages),
      history: List<ChatConversation>.from(_conversations),
      clearError: true,
    );
  }

  /// Compatibilidad con llamadas anteriores.
  void clear() => newConversation();

  void _syncActiveConversation() {
    if (state.messages.isEmpty || _activeId == null) {
      return;
    }

    final firstUser = state.messages.firstWhere(
      (item) => item.isUser,
      orElse: () => state.messages.first,
    );
    final title = _titleFrom(firstUser.text);
    final conversation = ChatConversation(
      id: _activeId!,
      title: title,
      createdAt: _activeCreatedAt ?? DateTime.now(),
      messages: List<ChatMessage>.from(state.messages),
    );

    final index = _conversations.indexWhere((item) => item.id == _activeId);
    if (index == -1) {
      _conversations.insert(0, conversation);
    } else {
      _conversations[index] = conversation;
    }

    if (_conversations.length > _maxConversations) {
      _conversations = _conversations.take(_maxConversations).toList();
    }

    state = state.copyWith(
      history: List<ChatConversation>.from(_conversations),
    );
    unawaited(_persistHistory());
  }

  String _titleFrom(String text) {
    final clean = text.replaceAll(RegExp(r'\s+'), ' ').trim();
    if (clean.isEmpty) {
      return 'Conversación';
    }
    return clean.length <= 52 ? clean : '${clean.substring(0, 52)}…';
  }

  Future<void> _restoreHistory() async {
    try {
      final preferences = await SharedPreferences.getInstance();
      final raw = preferences.getString(_storageKey);
      if (raw == null || raw.isEmpty) {
        return;
      }

      final decoded = jsonDecode(raw) as List;
      final restored = decoded
          .whereType<Map>()
          .map(
            (item) => ChatConversation.fromJson(
              Map<String, dynamic>.from(item),
            ),
          )
          .where((item) => item.id.isNotEmpty && item.messages.isNotEmpty)
          .toList();

      final existingIds = _conversations.map((item) => item.id).toSet();
      _conversations = [
        ..._conversations,
        ...restored.where((item) => !existingIds.contains(item.id)),
      ];

      if (mounted) {
        state = state.copyWith(
          history: List<ChatConversation>.from(_conversations),
        );
      }
    } catch (_) {
      // Si el historial está corrupto, se ignora y la app sigue funcionando.
    }
  }

  Future<void> _persistHistory() async {
    try {
      final preferences = await SharedPreferences.getInstance();
      await preferences.setString(
        _storageKey,
        jsonEncode(
          _conversations.map((conversation) => conversation.toJson()).toList(),
        ),
      );
    } catch (_) {
      // Persistir el historial es opcional; no debe romper el chat.
    }
  }
}
