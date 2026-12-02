package com.app_syr.inventory_service.observability;

import java.util.UUID;
import java.util.regex.Pattern;

public final class CorrelationId {

   

    public static final String HTTP_HEADER = "X-Correlation-ID";

    public static final String GRPC_METADATA_KEY = "x-correlation-id";

    public static final String MDC_KEY = "correlation_id";

    private static final Pattern VALID = Pattern.compile("^[A-Za-z0-9._-]{8,64}$");

    private CorrelationId() {
    }

    public static String resolve(String incoming) {
        return incoming != null && VALID.matcher(incoming).matches() ? incoming : UUID.randomUUID().toString();
    }
}
