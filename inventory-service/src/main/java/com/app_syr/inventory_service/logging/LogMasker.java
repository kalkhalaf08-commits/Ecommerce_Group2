package com.app_syr.inventory_service.logging;

import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.regex.Matcher;
import java.util.regex.Pattern;


public final class LogMasker {

    public static final String MASK = "***REDACTED***";

    private static final String WORDS = "password|passwd|pwd|token|secret|otp|authorization|cookie|api_?key|private_?key";

    private static final Pattern KEY_PATTERN = Pattern.compile("(?:^|_)(?:" + WORDS + ")(?:$|_)");

    private static final Pattern KEY_VALUE = Pattern.compile(
            "(?<key>(?<![A-Za-z0-9])(?:[A-Za-z0-9]+[_-])*(?:" + WORDS + ")(?:[_-][A-Za-z0-9]+)*(?![A-Za-z0-9]))"
                    + "(?<sep>[\"']?\\s*(?:=>|[:=])\\s*)"
                    + "(?<val>\"(?:[^\"\\\\]|\\\\.)*\"|'[^']*'|(?:(?:Bearer|Basic)\\s+)?[^\\s,&;}\"']+)",
            Pattern.CASE_INSENSITIVE);

    private static final Pattern BEARER =
            Pattern.compile("\\bBearer\\s+(?!\\*\\*\\*REDACTED)[A-Za-z0-9\\-._~+/]+=*", Pattern.CASE_INSENSITIVE);

    private static final Pattern JWT = Pattern.compile("\\beyJ[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]*");

    private LogMasker() {
    }

    /** Masks maps, lists and strings recursively; {@code key} is the map key the value was found under. */
    public static Object mask(Object value, String key) {
        if (key != null && isSensitiveKey(key)) {
            return MASK;
        }
        if (value instanceof Map<?, ?> map) {
            Map<String, Object> masked = new LinkedHashMap<>();
            map.forEach((k, v) -> masked.put(String.valueOf(k), mask(v, String.valueOf(k))));
            return masked;
        }
        if (value instanceof List<?> list) {
            return list.stream().map(v -> mask(v, null)).toList();
        }
        return value instanceof String text ? maskText(text) : value;
    }

    public static boolean isSensitiveKey(String key) {
        String snake = key.replaceAll("(?<!^)([A-Z])", "_$1").toLowerCase(Locale.ROOT).replace('-', '_'); // accessToken -> access_token
        return KEY_PATTERN.matcher(snake).find();
    }

    public static String maskText(String text) {
        Matcher m = KEY_VALUE.matcher(text);
        StringBuilder out = new StringBuilder();
        while (m.find()) {
            String val = m.group("val");
            String quote = val.startsWith("\"") || val.startsWith("'") ? val.substring(0, 1) : "";
            m.appendReplacement(out, Matcher.quoteReplacement(m.group("key") + m.group("sep") + quote + MASK + quote));
        }
        m.appendTail(out);

        String result = BEARER.matcher(out).replaceAll("Bearer " + MASK);
        return JWT.matcher(result).replaceAll(Matcher.quoteReplacement(MASK));
    }
}
