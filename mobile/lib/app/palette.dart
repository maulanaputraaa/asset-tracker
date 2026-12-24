import 'package:material_ui/material_ui.dart';

/// Token desain dari web (`web/src/app/globals.css`) — jaga tetap sinkron.
abstract final class AppColors {
  // Tema terang
  static const background = Color(0xFFF8F5F1);
  static const foreground = Color(0xFF1C1916);
  static const card = Color(0xFFFEFDFC);
  static const primary = Color(0xFFB13E06);
  static const primaryForeground = Color(0xFFFCFCFC);
  static const secondary = Color(0xFFE9E6E0);
  static const secondaryForeground = Color(0xFF272320);
  static const muted = Color(0xFFEEEBE5);
  static const mutedForeground = Color(0xFF4F4943);
  static const accent = Color(0xFFEBE3DB);
  static const destructive = Color(0xFFCC2827);
  static const border = Color(0xFFDDD8D2);
  static const input = Color(0xFFD2CDC5);

  // Panel gelap login (sama di kedua tema, mengikuti --sidebar web)
  static const sidebar = Color(0xFF1A1713);
  static const sidebarForeground = Color(0xFFE1DED8);
  static const brandWhite = Color(0xFFEAE8E3);
  static const brandOrange = Color(0xFFE57431);
}

/// Palet semantik yang mengikuti tema aktif (terang/gelap).
@immutable
class AppPalette extends ThemeExtension<AppPalette> {
  const AppPalette({
    required this.background,
    required this.foreground,
    required this.card,
    required this.primary,
    required this.primaryForeground,
    required this.secondary,
    required this.secondaryForeground,
    required this.muted,
    required this.mutedForeground,
    required this.accent,
    required this.destructive,
    required this.border,
    required this.input,
  });

  final Color background;
  final Color foreground;
  final Color card;
  final Color primary;
  final Color primaryForeground;
  final Color secondary;
  final Color secondaryForeground;
  final Color muted;
  final Color mutedForeground;
  final Color accent;
  final Color destructive;
  final Color border;
  final Color input;

  static const light = AppPalette(
    background: AppColors.background,
    foreground: AppColors.foreground,
    card: AppColors.card,
    primary: AppColors.primary,
    primaryForeground: AppColors.primaryForeground,
    secondary: AppColors.secondary,
    secondaryForeground: AppColors.secondaryForeground,
    muted: AppColors.muted,
    mutedForeground: AppColors.mutedForeground,
    accent: AppColors.accent,
    destructive: AppColors.destructive,
    border: AppColors.border,
    input: AppColors.input,
  );

  /// Nilai `.dark` web (oklch → hex).
  static const dark = AppPalette(
    background: Color(0xFF110F0D),
    foreground: Color(0xFFEDEBE7),
    card: Color(0xFF1A1815),
    primary: Color(0xFFEE8545),
    primaryForeground: Color(0xFF15110D),
    secondary: Color(0xFF262320),
    secondaryForeground: Color(0xFFEDEBE7),
    muted: Color(0xFF24211E),
    mutedForeground: Color(0xFFA29E98),
    accent: Color(0xFF2C2824),
    destructive: Color(0xFFF05653),
    border: Color(0x1AFFFFFF),
    input: Color(0x24FFFFFF),
  );

  static AppPalette of(BuildContext context) => Theme.of(context).extension<AppPalette>() ?? light;

  @override
  AppPalette copyWith({
    Color? background,
    Color? foreground,
    Color? card,
    Color? primary,
    Color? primaryForeground,
    Color? secondary,
    Color? secondaryForeground,
    Color? muted,
    Color? mutedForeground,
    Color? accent,
    Color? destructive,
    Color? border,
    Color? input,
  }) => AppPalette(
    background: background ?? this.background,
    foreground: foreground ?? this.foreground,
    card: card ?? this.card,
    primary: primary ?? this.primary,
    primaryForeground: primaryForeground ?? this.primaryForeground,
    secondary: secondary ?? this.secondary,
    secondaryForeground: secondaryForeground ?? this.secondaryForeground,
    muted: muted ?? this.muted,
    mutedForeground: mutedForeground ?? this.mutedForeground,
    accent: accent ?? this.accent,
    destructive: destructive ?? this.destructive,
    border: border ?? this.border,
    input: input ?? this.input,
  );

  @override
  AppPalette lerp(ThemeExtension<AppPalette>? other, double t) {
    if (other is! AppPalette) return this;
    return AppPalette(
      background: Color.lerp(background, other.background, t)!,
      foreground: Color.lerp(foreground, other.foreground, t)!,
      card: Color.lerp(card, other.card, t)!,
      primary: Color.lerp(primary, other.primary, t)!,
      primaryForeground: Color.lerp(primaryForeground, other.primaryForeground, t)!,
      secondary: Color.lerp(secondary, other.secondary, t)!,
      secondaryForeground: Color.lerp(secondaryForeground, other.secondaryForeground, t)!,
      muted: Color.lerp(muted, other.muted, t)!,
      mutedForeground: Color.lerp(mutedForeground, other.mutedForeground, t)!,
      accent: Color.lerp(accent, other.accent, t)!,
      destructive: Color.lerp(destructive, other.destructive, t)!,
      border: Color.lerp(border, other.border, t)!,
      input: Color.lerp(input, other.input, t)!,
    );
  }
}

const plexSans = 'PlexSans';
const plexMono = 'PlexMono';
