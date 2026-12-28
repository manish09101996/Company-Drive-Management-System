package com.arklehomes.drive;

import android.os.Bundle;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {
    @Override
    public void onCreate(Bundle savedInstanceState) {
        // Register native environment helper before BridgeActivity creates the WebView bridge
        registerPlugin(AppEnvironmentPlugin.class);
        super.onCreate(savedInstanceState);
    }
}
