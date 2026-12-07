import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_markdown_plus/flutter_markdown_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/widgets/brand_mark.dart';
import 'assistant_controller.dart';

class AssistantSheet extends ConsumerStatefulWidget {
  const AssistantSheet({super.key});

  @override
  ConsumerState<AssistantSheet> createState() => _AssistantSheetState();
}

class _AssistantSheetState extends ConsumerState<AssistantSheet> {
  final _controller = TextEditingController();
  final _scrollController = ScrollController();

  static const _suggestions = [
    ('¿Cómo puedo aumentar mis ventas este mes?', LucideIcons.trendingUp),
    ('¿Qué productos me conviene promocionar?', LucideIcons.tag),
    ('¿Cómo puedo mejorar el ticket promedio?', LucideIcons.receipt),
    ('Dame ideas para atraer más clientes', LucideIcons.store),
  ];

  @override
  void dispose() {
    _controller.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!_scrollController.hasClients) {
        return;
      }
      _scrollController.animateTo(
        _scrollController.position.maxScrollExtent,
        duration: const Duration(milliseconds: 260),
        curve: Curves.easeOut,
      );
    });
  }

  Future<void> _send([String? preset]) async {
    final text = preset ?? _controller.text;
    if (text.trim().isEmpty) {
      return;
    }

    _controller.clear();
    _scrollToBottom();
    await ref.read(assistantControllerProvider.notifier).send(text);
  }

  Future<void> _openHistory(List<ChatConversation> conversations) async {
    final selected = await showModalBottomSheet<ChatConversation>(
      context: context,
      showDragHandle: true,
      backgroundColor: context.palette.surface,
      builder: (_) => _HistorySheet(conversations: conversations),
    );

    if (selected != null) {
      ref
          .read(assistantControllerProvider.notifier)
          .openConversation(selected.id);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(assistantControllerProvider);
    final isEmpty = state.messages.isEmpty && !state.sending;

    ref.listen(assistantControllerProvider, (_, _) => _scrollToBottom());

    final media = MediaQuery.of(context);
    final availableHeight = media.size.height - media.viewInsets.bottom;
    final keyboardInset = media.viewInsets.bottom;

    return AnimatedPadding(
      duration: const Duration(milliseconds: 180),
      curve: Curves.easeOut,
      padding: EdgeInsets.only(bottom: keyboardInset),
      child: Container(
        height: availableHeight * 0.94,
        decoration: BoxDecoration(
          color: context.palette.surface,
          borderRadius: BorderRadius.vertical(top: Radius.circular(26)),
        ),
        child: Column(
          children: [
            const SizedBox(height: 9),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: context.palette.line,
                borderRadius: BorderRadius.circular(99),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(18, 14, 8, 12),
              child: Row(
                children: [
                  const BrandMark(size: 42, radius: 13),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'StyleIA',
                          style: Theme.of(context).textTheme.titleMedium
                              ?.copyWith(
                                fontWeight: FontWeight.w800,
                                letterSpacing: -0.3,
                              ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Tu asistente de negocio',
                          style: Theme.of(context).textTheme.bodySmall
                              ?.copyWith(
                                color: context.palette.muted,
                                fontSize: 11,
                              ),
                        ),
                      ],
                    ),
                  ),
                  if (state.history.isNotEmpty)
                    IconButton(
                      tooltip: 'Historial de conversaciones',
                      onPressed: () => _openHistory(state.history),
                      icon: const Icon(LucideIcons.history, size: 20),
                    ),
                  if (state.messages.isNotEmpty)
                    IconButton(
                      tooltip: 'Nueva conversación (la actual se guarda)',
                      onPressed: () => ref
                          .read(assistantControllerProvider.notifier)
                          .newConversation(),
                      icon: const Icon(LucideIcons.messageSquarePlus, size: 20),
                    ),
                  IconButton(
                    tooltip: 'Cerrar',
                    onPressed: () => Navigator.of(context).pop(),
                    icon: const Icon(LucideIcons.x, size: 21),
                  ),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: isEmpty
                  ? _EmptyAssistant(
                      suggestions: _suggestions,
                      onSuggestion: _send,
                      historyCount: state.history.length,
                      onOpenHistory: state.history.isEmpty
                          ? null
                          : () => _openHistory(state.history),
                    )
                  : ListView.builder(
                      controller: _scrollController,
                      padding: const EdgeInsets.fromLTRB(16, 16, 16, 12),
                      itemCount:
                          state.messages.length + (state.sending ? 1 : 0),
                      itemBuilder: (context, index) {
                        if (state.sending && index == state.messages.length) {
                          return const _TypingBubble();
                        }
                        return _MessageBubble(message: state.messages[index]);
                      },
                    ),
            ),
            if (state.error != null)
              Container(
                margin: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.red.withValues(alpha: 0.06),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppColors.red.withValues(alpha: 0.15),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(
                      LucideIcons.alertCircle,
                      color: AppColors.red,
                      size: 17,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        state.error!,
                        style: const TextStyle(
                          color: AppColors.red,
                          fontSize: 12,
                          height: 1.35,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            if (!isEmpty)
              SizedBox(
                height: 40,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: _suggestions.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 8),
                  itemBuilder: (context, index) {
                    return ActionChip(
                      label: Text(
                        _suggestions[index].$1,
                        style: const TextStyle(fontSize: 11),
                      ),
                      onPressed: state.sending
                          ? null
                          : () => _send(_suggestions[index].$1),
                    );
                  },
                ),
              ),
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                child: Column(
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _controller,
                            minLines: 1,
                            maxLines: 4,
                            textCapitalization: TextCapitalization.sentences,
                            onSubmitted: (_) => _send(),
                            decoration: const InputDecoration(
                              hintText: 'Pregunta sobre tu negocio...',
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        SizedBox(
                          width: 50,
                          height: 50,
                          child: FilledButton(
                            style: FilledButton.styleFrom(
                              backgroundColor:
                                  Theme.of(context).brightness ==
                                      Brightness.dark
                                  ? Colors.white
                                  : AppColors.ink,
                              foregroundColor:
                                  Theme.of(context).brightness ==
                                      Brightness.dark
                                  ? AppColors.ink
                                  : Colors.white,
                              padding: EdgeInsets.zero,
                              minimumSize: const Size(50, 50),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(14),
                              ),
                            ),
                            onPressed: state.sending ? null : () => _send(),
                            child: const Icon(LucideIcons.arrowUp, size: 21),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _EmptyAssistant extends StatelessWidget {
  const _EmptyAssistant({
    required this.suggestions,
    required this.onSuggestion,
    required this.historyCount,
    required this.onOpenHistory,
  });

  final List<(String, IconData)> suggestions;
  final ValueChanged<String> onSuggestion;
  final int historyCount;
  final VoidCallback? onOpenHistory;

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 28, 20, 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '¿En qué te ayudo hoy?',
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              fontWeight: FontWeight.w800,
              height: 1.1,
              letterSpacing: -0.9,
              fontSize: 27,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Puedo ayudarte a entender tu negocio, encontrar oportunidades y tomar mejores decisiones para Style Geek Wear.',
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
              color: context.palette.muted,
              height: 1.45,
            ),
          ),
          const SizedBox(height: 20),
          for (final suggestion in suggestions) ...[
            InkWell(
              onTap: () => onSuggestion(suggestion.$1),
              borderRadius: BorderRadius.circular(14),
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 13,
                ),
                decoration: BoxDecoration(
                  color: context.palette.bg,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: context.palette.line),
                ),
                child: Row(
                  children: [
                    Icon(
                      suggestion.$2,
                      size: 18,
                      color: context.palette.inkSoft,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        suggestion.$1,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                    Icon(
                      LucideIcons.arrowUpRight,
                      size: 15,
                      color: context.palette.muted,
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 8),
          ],
          const SizedBox(height: 6),
          Row(
            children: [
              Icon(
                LucideIcons.pencilLine,
                size: 14,
                color: context.palette.muted,
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  'Escribe una pregunta personalizada acerca del negocio en la caja de texto del chat.',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: context.palette.muted,
                    fontSize: 11.5,
                    fontStyle: FontStyle.italic,
                  ),
                ),
              ),
            ],
          ),
          if (onOpenHistory != null) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: onOpenHistory,
                icon: const Icon(LucideIcons.history, size: 16),
                label: Text(
                  'Ver conversaciones anteriores ($historyCount)',
                  style: const TextStyle(fontSize: 12),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Lista de conversaciones guardadas para poder releerlas o continuarlas.
class _HistorySheet extends StatelessWidget {
  const _HistorySheet({required this.conversations});

  final List<ChatConversation> conversations;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Conversaciones anteriores',
              style: Theme.of(
                context,
              ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              'Toca una conversación para leerla o continuarla. Se guardan en este dispositivo.',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: context.palette.muted,
                fontSize: 11.5,
              ),
            ),
            const SizedBox(height: 12),
            ConstrainedBox(
              constraints: BoxConstraints(
                maxHeight: MediaQuery.sizeOf(context).height * 0.55,
              ),
              child: ListView.separated(
                shrinkWrap: true,
                itemCount: conversations.length,
                separatorBuilder: (_, _) => const SizedBox(height: 6),
                itemBuilder: (context, index) {
                  final conversation = conversations[index];
                  final assistantMessages = conversation.messages
                      .where((message) => !message.isUser)
                      .length;

                  return InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () => Navigator.of(context).pop(conversation),
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: context.palette.bg,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: context.palette.line),
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 34,
                            height: 34,
                            decoration: BoxDecoration(
                              color: context.palette.purpleSoft,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Icon(
                              LucideIcons.messageSquare,
                              size: 17,
                              color: AppColors.purple,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  conversation.title,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '$assistantMessages respuestas · ${formatDate(conversation.createdAt, pattern: 'd MMM, HH:mm')}',
                                  style: TextStyle(
                                    fontSize: 10.5,
                                    color: context.palette.muted,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Icon(
                            LucideIcons.chevronRight,
                            size: 16,
                            color: context.palette.muted,
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MessageBubble extends StatelessWidget {
  const _MessageBubble({required this.message});

  static const _copyStart = '[[COPIA]]';
  static const _copyEnd = '[[/COPIA]]';

  final ChatMessage message;

  /// Quita las marcas de copia para que no se vean en el chat.
  String _displayText(String text) {
    return text.replaceAll(_copyStart, '').replaceAll(_copyEnd, '').trim();
  }

  /// Extrae el bloque que la IA marcó como entregable. Devuelve null si
  /// no hay marcas, para no ofrecer el botón de copiar.
  String? _copySegment(String text) {
    final start = text.indexOf(_copyStart);
    if (start == -1) {
      return null;
    }

    final end = text.indexOf(_copyEnd, start + _copyStart.length);
    if (end == -1) {
      return null;
    }

    final segment = text.substring(start + _copyStart.length, end).trim();
    return segment.isEmpty ? null : segment;
  }

  @override
  Widget build(BuildContext context) {
    final isUser = message.isUser;
    final displayText = _displayText(message.text);
    final fromApi = message.copyText?.trim();
    final copySegment = (fromApi != null && fromApi.isNotEmpty)
        ? fromApi
        : _copySegment(message.text);

    // Solo mostramos "Copiar" cuando hay un entregable real. Así nunca se
    // copia un análisis completo ni una respuesta con tablas por accidente.
    final showCopy = copySegment != null;

    return Align(
      alignment: isUser ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.sizeOf(context).width * (isUser ? 0.84 : 0.94),
        ),
        decoration: BoxDecoration(
          color: isUser ? AppColors.ink : context.palette.surface,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(16),
            topRight: const Radius.circular(16),
            bottomLeft: Radius.circular(isUser ? 16 : 4),
            bottomRight: Radius.circular(isUser ? 4 : 16),
          ),
          border: isUser ? null : Border.all(color: context.palette.line),
        ),
        child: isUser
            ? Text(
                displayText,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12.5,
                  height: 1.4,
                ),
              )
            : Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  MarkdownBody(
                    data: displayText,
                    selectable: true,
                    fitContent: true,
                    styleSheet: MarkdownStyleSheet(
                      p: TextStyle(
                        fontSize: 12.5,
                        height: 1.42,
                        color: context.palette.ink,
                      ),
                      listBullet: TextStyle(
                        fontSize: 12.5,
                        height: 1.4,
                        color: context.palette.ink,
                      ),
                      strong: TextStyle(
                        fontWeight: FontWeight.w700,
                        color: context.palette.ink,
                      ),
                      h1: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        height: 1.25,
                        color: context.palette.ink,
                      ),
                      h2: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                        height: 1.25,
                        color: context.palette.ink,
                      ),
                      h3: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        height: 1.3,
                        color: context.palette.ink,
                      ),
                      blockSpacing: 7,
                      tableHead: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                        height: 1.25,
                        color: context.palette.ink,
                      ),
                      tableBody: TextStyle(
                        fontSize: 10,
                        height: 1.3,
                        color: context.palette.ink,
                      ),
                      tableHeadAlign: TextAlign.left,
                      tableColumnWidth: const IntrinsicColumnWidth(),
                      tableScrollbarThumbVisibility: true,
                      tableCellsPadding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 5,
                      ),
                      tableBorder: TableBorder.all(
                        color: context.palette.line,
                        width: 0.6,
                      ),
                    ),
                  ),
                  if (showCopy) ...[
                    const SizedBox(height: 2),
                    Align(
                      alignment: Alignment.centerRight,
                      child: _CopyButton(text: copySegment),
                    ),
                  ],
                ],
              ),
      ),
    );
  }
}

/// Copia la respuesta del asistente al portapapeles (útil para pegar
/// textos de marketing en redes sociales o WhatsApp).
class _CopyButton extends StatefulWidget {
  const _CopyButton({required this.text});

  final String text;

  @override
  State<_CopyButton> createState() => _CopyButtonState();
}

class _CopyButtonState extends State<_CopyButton> {
  bool _copied = false;
  Timer? _resetTimer;

  @override
  void dispose() {
    _resetTimer?.cancel();
    super.dispose();
  }

  Future<void> _copy() async {
    await Clipboard.setData(ClipboardData(text: widget.text));
    if (!mounted) {
      return;
    }

    setState(() => _copied = true);
    _resetTimer?.cancel();
    _resetTimer = Timer(const Duration(seconds: 2), () {
      if (mounted) {
        setState(() => _copied = false);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final color = _copied ? AppColors.green : context.palette.muted;

    return InkWell(
      borderRadius: BorderRadius.circular(8),
      onTap: _copy,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              _copied ? LucideIcons.check : LucideIcons.copy,
              size: 13,
              color: color,
            ),
            const SizedBox(width: 5),
            Text(
              _copied ? 'Copiado' : 'Copiar',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _TypingBubble extends StatefulWidget {
  const _TypingBubble();

  @override
  State<_TypingBubble> createState() => _TypingBubbleState();
}

class _TypingBubbleState extends State<_TypingBubble>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 1100),
  )..repeat();

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: Alignment.centerLeft,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(4, 4, 4, 14),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const BrandMark(size: 16, radius: 5),
            const SizedBox(width: 8),
            Text(
              'Pensando',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: context.palette.muted,
                fontSize: 12.5,
                fontWeight: FontWeight.w500,
              ),
            ),
            const SizedBox(width: 4),
            AnimatedBuilder(
              animation: _controller,
              builder: (context, _) {
                return Row(
                  mainAxisSize: MainAxisSize.min,
                  children: List.generate(3, (index) {
                    final phase =
                        (_controller.value - index * 0.16) * 2 * math.pi;
                    final opacity =
                        0.25 + (0.75 * (0.5 + 0.5 * math.sin(phase)));

                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 1.5),
                      child: Opacity(
                        opacity: opacity,
                        child: Container(
                          width: 4,
                          height: 4,
                          decoration: const BoxDecoration(
                            color: AppColors.purple,
                            shape: BoxShape.circle,
                          ),
                        ),
                      ),
                    );
                  }),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}
