package com.app_syr.inventory_service.logging;

import ch.qos.logback.classic.spi.ILoggingEvent;
import ch.qos.logback.classic.spi.ThrowableProxyUtil;
import org.slf4j.event.KeyValuePair;
import org.springframework.boot.logging.structured.StructuredLogFormatter;

import java.time.Instant;
import java.util.LinkedHashMap;
import java.util.Map;

/**
 * Spring Boot's built-in structured logging, with our own format: one masked JSON object per line,
 * using the same field names as the Laravel services (timestamp, level, service, instance, correlation_id, ...).
 * Enabled with  logging.structured.format.console  in application.yaml.
 */
public class JsonLogFormatter implements StructuredLogFormatter<ILoggingEvent> {

    private static final String SERVICE = System.getenv().getOrDefault("LOG_SERVICE_NAME", "inventory-service");
    private static final String INSTANCE = System.getenv().getOrDefault("HOSTNAME", "unknown"); // container id in Docker

    @Override
    public String format(ILoggingEvent event) {
        Map<String, Object> mdc = new LinkedHashMap<>(event.getMDCPropertyMap());
        Object correlationId = mdc.remove("correlation_id");

        Map<String, Object> context = new LinkedHashMap<>(mdc);
        if (event.getKeyValuePairs() != null) {
            for (KeyValuePair pair : event.getKeyValuePairs()) {
                context.put(pair.key, pair.value);
            }
        }

        Map<String, Object> entry = new LinkedHashMap<>();
        entry.put("timestamp", Instant.ofEpochMilli(event.getTimeStamp()).toString());
        entry.put("level", event.getLevel().toString());
        entry.put("service", SERVICE);
        entry.put("instance", INSTANCE);
        entry.put("correlation_id", correlationId);
        entry.put("logger", event.getLoggerName());
        entry.put("thread", event.getThreadName());
        entry.put("message", event.getFormattedMessage());
        if (!context.isEmpty()) {
            entry.put("context", context);
        }
        if (event.getThrowableProxy() != null) {
            entry.put("exception", ThrowableProxyUtil.asString(event.getThrowableProxy()));
        }

        return MiniJson.toJson(LogMasker.mask(entry, null)) + "\n";
    }
}
