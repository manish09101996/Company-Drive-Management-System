# Keep Capacitor core, bridge, plugins, and custom native plugins
-keepattributes *Annotation*,Signature,SourceFile,LineNumberTable
-keep class com.getcapacitor.** { *; }
-keep class com.arklehomes.drive.** { *; }
-keep class com.capacitorjs.** { *; }
-keep class io.capawesome.** { *; }
-keep class ee.forgr.biometric.** { *; }
-keepclassmembers class * extends com.getcapacitor.Plugin {
    @com.getcapacitor.PluginMethod public *;
    @com.getcapacitor.annotation.ActivityCallback *;
    @com.getcapacitor.annotation.PermissionCallback *;
}
-keepclassmembers class * {
    @android.webkit.JavascriptInterface <methods>;
}
-dontwarn com.google.firebase.**
-dontwarn okhttp3.**
