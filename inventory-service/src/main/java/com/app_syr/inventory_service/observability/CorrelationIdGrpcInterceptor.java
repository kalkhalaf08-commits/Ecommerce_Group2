package com.app_syr.inventory_service.observability;

import io.grpc.ForwardingServerCall;
import io.grpc.ForwardingServerCallListener;
import io.grpc.Metadata;
import io.grpc.ServerCall;
import io.grpc.ServerCallHandler;
import io.grpc.ServerInterceptor;
import io.grpc.Status;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.slf4j.MDC;
import org.springframework.core.Ordered;
import org.springframework.core.annotation.Order;
import org.springframework.grpc.server.GlobalServerInterceptor;
import org.springframework.stereotype.Component;





@Component
@GlobalServerInterceptor
@Order(Ordered.HIGHEST_PRECEDENCE)
public class CorrelationIdGrpcInterceptor implements ServerInterceptor {

    private static final Logger log = LoggerFactory.getLogger(CorrelationIdGrpcInterceptor.class);
    private static final Metadata.Key<String> KEY =
            Metadata.Key.of(CorrelationId.GRPC_METADATA_KEY, Metadata.ASCII_STRING_MARSHALLER);

    @Override
    public <ReqT, RespT> ServerCall.Listener<ReqT> interceptCall(
            ServerCall<ReqT, RespT> call, Metadata headers, ServerCallHandler<ReqT, RespT> next) {

        String id = CorrelationId.resolve(headers.get(KEY));
        String method = call.getMethodDescriptor().getBareMethodName();
        long start = System.nanoTime();

        ServerCall<ReqT, RespT> loggingCall = new ForwardingServerCall.SimpleForwardingServerCall<>(call) {
            @Override
            public void close(Status status, Metadata trailers) {
                inMdc(id, () -> log.atInfo()
                        .addKeyValue("grpc_method", method)
                        .addKeyValue("grpc_status", status.getCode().name())
                        .addKeyValue("duration_ms", (System.nanoTime() - start) / 1_000_000)
                        .log("grpc.call.completed"));
                super.close(status, trailers);
            }
        };

        ServerCall.Listener<ReqT> delegate = next.startCall(loggingCall, headers);

        return new ForwardingServerCallListener.SimpleForwardingServerCallListener<>(delegate) {
            @Override
            public void onMessage(ReqT message) {
                inMdc(id, () -> super.onMessage(message));
            }

            @Override
            public void onHalfClose() { // the service method (and its transaction) runs here
                inMdc(id, super::onHalfClose);
            }

            @Override
            public void onCancel() {
                inMdc(id, super::onCancel);
            }

            @Override
            public void onComplete() {
                inMdc(id, super::onComplete);
            }

            @Override
            public void onReady() {
                inMdc(id, super::onReady);
            }
        };
    }

    private static void inMdc(String id, Runnable action) {
        MDC.put(CorrelationId.MDC_KEY, id);
        try {
            action.run();
        } finally {
            MDC.remove(CorrelationId.MDC_KEY);
        }
    }
}
