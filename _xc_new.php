                <!-- One big stage, video-style: the active place fills it edge
                     to edge, the other places wait as small thumbnails at the
                     top right. The bike shown always comes from the `bikes`
                     table, so the fleet and this section never drift apart. -->
                <div class="xc-stage" id="terrain-row" role="group" aria-label="Ride terrains">
                    <?php $spotIndex = 0; ?>
                    <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                        <?php
                        $spotBike  = $terrainBike[$spotCategory] ?? null;
                        $spotPhoto = $spotBike['image_url'] ?? $spot['photo'];
                        $isOpen    = $spotIndex === 0;
                        ?>
                        <img class="xc-bg<?php echo $isOpen ? ' is-active' : ''; ?>"
                             src="<?php echo e($spotPhoto); ?>"
                             alt="<?php echo $isOpen ? e($spot['place']) . ' riding terrain' : ''; ?>"
                             loading="<?php echo $isOpen ? 'eager' : 'lazy'; ?>"
                             decoding="async" width="1600" height="900">
                        <?php $spotIndex++; ?>
                    <?php endforeach; ?>

                    <span class="xc-stage-shade" aria-hidden="true"></span>

                    <!-- Thumbnails: one per place, click to open it -->
                    <div class="xc-thumbs">
                        <?php $spotIndex = 0; ?>
                        <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                            <button type="button"
                                    class="xc-thumb<?php echo $spotIndex === 0 ? ' is-active' : ''; ?>"
                                    aria-pressed="<?php echo $spotIndex === 0 ? 'true' : 'false'; ?>"
                                    aria-label="Show <?php echo e($spot['place']); ?>">
                                <img src="<?php echo e($terrainBike[$spotCategory]['image_url'] ?? $spot['photo']); ?>"
                                     alt="" loading="lazy" decoding="async" width="200" height="280">
                                <span class="xc-thumb-label"><?php echo $spot['place']; ?></span>
                            </button>
                            <?php $spotIndex++; ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Copy block per place; only the open one is visible -->
                    <?php $spotIndex = 0; ?>
                    <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                        <?php $spotBike = $terrainBike[$spotCategory] ?? null; ?>
                        <div class="xc-copy<?php echo $spotIndex === 0 ? ' is-active' : ''; ?>"
                             aria-hidden="<?php echo $spotIndex === 0 ? 'false' : 'true'; ?>">
                            <p class="xc-kicker"><?php echo $spot['kicker']; ?></p>
                            <h3 class="xc-title"><?php echo $spot['place']; ?></h3>
                            <p class="xc-desc"><?php echo $spot['desc']; ?></p>
                            <dl class="xc-facts">
                                <div>
                                    <dt>Surface</dt>
                                    <dd><?php echo e($spot['surface']); ?></dd>
                                </div>
                                <div>
                                    <dt>Best for</dt>
                                    <dd><?php echo e($spot['suits']); ?></dd>
                                </div>
                            </dl>

                            <?php if ($spotBike): ?>
                                <div class="xc-bike">
                                    <span class="xc-bike-label">Bike for this place</span>
                                    <p class="xc-bike-name"><?php echo e($spotBike['name']); ?></p>
                                    <p class="xc-bike-price">
                                        <strong>&#8369;<?php echo number_format((float) $spotBike['price_per_day'], 2); ?></strong> / day
                                        <span class="xc-bike-status status-<?php echo strtolower((string) $spotBike['status']); ?>">
                                            <?php echo e($spotBike['status']); ?>
                                        </span>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="xc-bike">
                                    <span class="xc-bike-label">Bike for this place</span>
                                    <p class="xc-bike-name">Coming soon</p>
                                </div>
                            <?php endif; ?>

                            <a class="xc-cta" href="#catalogue"
                               onclick="filterCategory('<?php echo e($spotCategory); ?>')">
                                See <?php echo e($spotCategory); ?> bikes
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"
                                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 6l6 6-6 6"/>
                                </svg>
                            </a>
                        </div>
                        <?php $spotIndex++; ?>
                    <?php endforeach; ?>

                    <!-- Nav arrows + progress line + counter, like the reference -->
                    <div class="xc-controls">
                        <button type="button" class="xc-arrow" id="terrain-prev" aria-label="Previous place">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        </button>
                        <div class="xc-progress" id="terrain-progress" aria-hidden="true">
                            <?php for ($i = 0; $i < count($terrainSpots); $i++): ?>
                                <span class="xc-bar<?php echo $i === 0 ? ' is-active' : ''; ?>"></span>
                            <?php endfor; ?>
                        </div>
                        <span class="xc-counter" id="terrain-counter" aria-hidden="true">1 / <?php echo count($terrainSpots); ?></span>
                        <button type="button" class="xc-arrow" id="terrain-next" aria-label="Next place">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>
