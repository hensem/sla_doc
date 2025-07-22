ARG CI_REGISTRY
ARG SERVER_IMAGE_TAG

FROM $CI_REGISTRY/server/oosz/merchant-portal/apiserver/base-image:$SERVER_IMAGE_TAG

COPY . /var/www/

RUN chown -hR www-data:www-data /var/www/

