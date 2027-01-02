# Deploys the API and the storage to MiniStack as Lambdas with the layers of Bref (ADR 0053, 0054): a layer is
# the /opt of a Bref image, the code of a function only the local bootstrap, the repository being mounted in it.
# The runtime of Bref is the one of the layer on AWS (bref/php-85:3.0.10 = layer php-85:21, apps/*/infra/lambda.tf)
# and of docker/php, imagick and GD too (the images of these digests = layers imagick-php-85:4 and gd-php-85:1,
# published without a version tag): a new version of Bref changes the three (ADR 0056).
FROM bref/php-85:3.0.10 AS php
FROM bref/extra-imagick-php-85:3@sha256:b6ea36cf9e6bdd8e9a73b20dcf2b578eee27a914785ddf28da07624fb48c303d AS imagick
FROM bref/extra-gd-php-85@sha256:f2ef519e9e5b6fe61008e2290f9fa3ba4e7378e6594be2616eeb402a7452803f AS gd

FROM amazon/aws-cli:2.44.10
RUN yum install -y -q zip jq && yum clean all
# the layers of the images above, named after their version
ENV PHP_LAYER=bref-php-85-3-0-10 \
    IMAGICK_LAYER=bref-imagick-php-85-4 \
    GD_LAYER=bref-gd-php-85-1
COPY --from=php /opt /build/php
COPY --from=imagick /opt /build/imagick
COPY --from=gd /opt /build/gd
COPY bootstrap /build/function/bootstrap
RUN chmod +x /build/function/bootstrap \
    && cd /build/php && zip -q -r -y /build/php.zip . \
    && cd /build/imagick && zip -q -r -y /build/imagick.zip . \
    && cd /build/gd && zip -q -r -y /build/gd.zip . \
    && cd /build/function && zip -q /build/function.zip bootstrap
COPY deploy.sh /usr/local/bin/deploy
ENTRYPOINT ["/usr/local/bin/deploy"]
