import 'package:material_ui/material_ui.dart';

/// Token desain dari web (`web/src/app/globals.css`, tema terang) — jaga tetap sinkron.
abstract final class AppColors {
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
  static const sidebar = Color(0xFF1A1713);
  static const sidebarForeground = Color(0xFFE1DED8);
  static const sidebarPrimary = Color(0xFFD55C13);
  static const sidebarAccent = Color(0xFF2B2722);
  static const sidebarLine = Color(0xFF35302A);
  static const brandWhite = Color(0xFFEAE8E3);
  static const brandOrange = Color(0xFFE57431);
}

const plexSans = 'PlexSans';
const plexMono = 'PlexMono';

const _radiusMd = 5.0;
const _radiusLg = 6.0;

ThemeData appTheme() {
  final scheme = ColorScheme(
    brightness: Brightness.light,
    primary: AppColors.primary,
    onPrimary: AppColors.primaryForeground,
    secondary: AppColors.secondary,
    onSecondary: AppColors.secondaryForeground,
    error: AppColors.destructive,
    onError: AppColors.primaryForeground,
    surface: AppColors.background,
    onSurface: AppColors.foreground,
    surfaceContainerLowest: AppColors.card,
    surfaceContainerLow: AppColors.card,
    surfaceContainer: AppColors.muted,
    surfaceContainerHigh: AppColors.secondary,
    surfaceContainerHighest: AppColors.accent,
    outline: AppColors.border,
    outlineVariant: AppColors.border,
    onSurfaceVariant: AppColors.mutedForeground,
  );

  final base = Typography.material2021().black.apply(
    fontFamily: plexSans,
    bodyColor: AppColors.foreground,
    displayColor: AppColors.foreground,
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    fontFamily: plexSans,
    scaffoldBackgroundColor: AppColors.background,
    canvasColor: AppColors.background,
    textTheme: base.copyWith(
      headlineSmall: base.headlineSmall?.copyWith(fontSize: 24, fontWeight: FontWeight.w600, letterSpacing: -0.3),
      titleLarge: base.titleLarge?.copyWith(fontSize: 20, fontWeight: FontWeight.w600, letterSpacing: -0.2),
      titleMedium: base.titleMedium?.copyWith(fontSize: 15, fontWeight: FontWeight.w600),
      bodyMedium: base.bodyMedium?.copyWith(fontSize: 14),
      bodySmall: base.bodySmall?.copyWith(fontSize: 12, color: AppColors.mutedForeground),
      labelLarge: base.labelLarge?.copyWith(fontSize: 14, fontWeight: FontWeight.w500),
    ),
    appBarTheme: AppBarThemeData(
      backgroundColor: AppColors.background,
      foregroundColor: AppColors.foreground,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleSpacing: 16,
      toolbarHeight: 56,
      titleTextStyle: const TextStyle(
        fontFamily: plexMono,
        fontSize: 12,
        fontWeight: FontWeight.w400,
        color: AppColors.foreground,
      ),
      iconTheme: const IconThemeData(color: AppColors.mutedForeground, size: 20),
      actionsIconTheme: const IconThemeData(color: AppColors.mutedForeground, size: 20),
      shape: const Border(bottom: BorderSide(color: AppColors.border)),
    ),
    cardTheme: CardThemeData(
      color: AppColors.card,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(_radiusLg),
        side: const BorderSide(color: AppColors.border),
      ),
    ),
    inputDecorationTheme: InputDecorationThemeData(
      filled: true,
      fillColor: AppColors.card,
      isDense: true,
      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      hintStyle: const TextStyle(fontFamily: plexSans, fontSize: 14, color: AppColors.mutedForeground),
      labelStyle: const TextStyle(
        fontFamily: plexMono,
        fontSize: 11,
        letterSpacing: 0.8,
        color: AppColors.mutedForeground,
      ),
      floatingLabelStyle: const TextStyle(fontFamily: plexMono, fontSize: 11, letterSpacing: 0.8, color: AppColors.primary),
      errorStyle: const TextStyle(fontFamily: plexSans, fontSize: 12, color: AppColors.destructive),
      border: _outline(AppColors.input),
      enabledBorder: _outline(AppColors.input),
      focusedBorder: _outline(AppColors.primary, 1.6),
      errorBorder: _outline(AppColors.destructive),
      focusedErrorBorder: _outline(AppColors.destructive, 1.6),
      disabledBorder: _outline(AppColors.border),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: ButtonStyle(
        backgroundColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.disabled) ? AppColors.primary.withValues(alpha: 0.5) : AppColors.primary,
        ),
        foregroundColor: const WidgetStatePropertyAll(AppColors.primaryForeground),
        elevation: const WidgetStatePropertyAll(0),
        minimumSize: const WidgetStatePropertyAll(Size(0, 40)),
        padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 14)),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: ButtonStyle(
        backgroundColor: const WidgetStatePropertyAll(AppColors.background),
        foregroundColor: const WidgetStatePropertyAll(AppColors.foreground),
        elevation: const WidgetStatePropertyAll(0),
        minimumSize: const WidgetStatePropertyAll(Size(0, 40)),
        padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 14)),
        side: const WidgetStatePropertyAll(BorderSide(color: AppColors.border)),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: ButtonStyle(
        foregroundColor: const WidgetStatePropertyAll(AppColors.primary),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    iconButtonTheme: IconButtonThemeData(
      style: ButtonStyle(
        foregroundColor: const WidgetStatePropertyAll(AppColors.mutedForeground),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
      ),
    ),
    dividerTheme: const DividerThemeData(color: AppColors.border, thickness: 1, space: 1),
    dialogTheme: DialogThemeData(
      backgroundColor: AppColors.card,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusLg)),
      titleTextStyle: const TextStyle(fontFamily: plexSans, fontSize: 16, fontWeight: FontWeight.w600, color: AppColors.foreground),
      contentTextStyle: const TextStyle(fontFamily: plexSans, fontSize: 14, color: AppColors.mutedForeground),
    ),
    snackBarTheme: SnackBarThemeData(
      backgroundColor: AppColors.foreground,
      contentTextStyle: const TextStyle(fontFamily: plexSans, fontSize: 13, color: AppColors.card),
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd)),
    ),
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: AppColors.primary),
    dropdownMenuTheme: DropdownMenuThemeData(
      menuStyle: MenuStyle(
        backgroundColor: const WidgetStatePropertyAll(AppColors.card),
        surfaceTintColor: const WidgetStatePropertyAll(Colors.transparent),
      ),
    ),
  );
}

OutlineInputBorder _outline(Color color, [double width = 1]) => OutlineInputBorder(
  borderRadius: BorderRadius.circular(_radiusMd),
  borderSide: BorderSide(color: color, width: width),
);

/// Gaya teks label mono kecil ala web (`font-mono text-[11px] uppercase tracking-wider`).
const monoLabelStyle = TextStyle(
  fontFamily: plexMono,
  fontSize: 11,
  letterSpacing: 0.8,
  color: AppColors.mutedForeground,
);
