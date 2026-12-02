package com.app_syr.inventory_service.scheduler;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.scheduling.annotation.Scheduled;
import org.springframework.stereotype.Component;

import java.util.List;

/** The cron job: releases PENDING reservations whose 5-minute TTL has elapsed. */
@Component
public class ReservationExpiryJob {

//    private static final Logger log = LoggerFactory.getLogger(ReservationExpiryJob.class);
//
//    private final ReservationExpiryService expiryService;
//    private final int batchSize;
//
//    public ReservationExpiryJob(ReservationExpiryService expiryService,
//                                @Value("${inventory.reservation.expiry-batch-size:100}") int batchSize) {
//        this.expiryService = expiryService;
//        this.batchSize = batchSize;
//    }
//
//    @Scheduled(cron = "${inventory.reservation.expiry-cron:*/30 * * * * *}")
//    public void releaseExpiredReservations() {
//        List<String> candidates = expiryService.findExpiredIds(batchSize);
//        int expired = 0;
//
//        for (String id : candidates) {
//            try {
//                if (expiryService.expire(id)) {
//                    expired++;
//                }
//            } catch (RuntimeException e) {
//                log.warn("reservation.expire.failed id={} error={}", id, e.getMessage());
//            }
//        }
//
//        if (expired > 0) {
//            log.info("reservation.expiry.sweep expired={} candidates={}", expired, candidates.size());
//        }
//    }
}
