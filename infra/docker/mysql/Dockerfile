FROM mysql:9.7

ENV TZ=UTC

COPY ./infra/docker/mysql/*.cnf /etc/mysql/conf.d/

RUN mkdir -p /var/log/mysql && chown mysql:mysql /var/log/mysql
