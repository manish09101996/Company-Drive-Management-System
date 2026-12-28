package com.arklehomes.drive;

import android.content.Context;
import android.os.Build;
import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;
import java.lang.reflect.Method;
import java.util.List;

/**
 * Exposes safe native runtime diagnostics to the WebView so optional plugins
 * like Firebase PushNotifications are only invoked when properly configured.
 */
@CapacitorPlugin(name = "AppEnvironment")
public class AppEnvironmentPlugin extends Plugin {

    @PluginMethod
    public void getInfo(PluginCall call) {
        JSObject ret = new JSObject();
        ret.put("platform", "android");
        ret.put("sdkInt", Build.VERSION.SDK_INT);
        ret.put("firebaseConfigured", isFirebaseInitialized(getContext()));
        call.resolve(ret);
    }

    private boolean isFirebaseInitialized(Context context) {
        if (context == null) {
            return false;
        }
        try {
            // Check generated google-services resource ID first (exists only if google-services.json was applied)
            int appIdRes = context.getResources().getIdentifier("google_app_id", "string", context.getPackageName());
            if (appIdRes == 0) {
                return false;
            }
            Class<?> firebaseAppClass = Class.forName("com.google.firebase.FirebaseApp");
            Method getAppsMethod = firebaseAppClass.getMethod("getApps", Context.class);
            Object apps = getAppsMethod.invoke(null, context);
            return apps instanceof List && !((List<?>) apps).isEmpty();
        } catch (Throwable ignored) {
            return false;
        }
    }
}
