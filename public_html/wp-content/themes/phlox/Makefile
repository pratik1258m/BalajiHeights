# Phlox local development helpers (ddev)

ROOT_DIR := $(abspath $(dir $(lastword $(MAKEFILE_LIST))))
SCRIPTS  := $(ROOT_DIR)/scripts/dev

.PHONY: help install setup

help:
	@printf '%s\n' \
	  'Phlox ddev targets:' \
	  '  make install  One-time: configure ddev, WordPress core, theme + plugin links' \
	  '  make setup    Start project, ensure WP installed, activate theme' \
	  '' \
	  'Env overrides:' \
	  '  PHLOX_PLUGIN_MODE=clone|link' \
	  '  PHLOX_PLUGINS_DIR=/path/to/plugins' \
	  '  PHLOX_ADMIN_USER / PHLOX_ADMIN_PASS / PHLOX_ADMIN_EMAIL / PHLOX_SITE_TITLE'

install:
	@bash "$(SCRIPTS)/install.sh"

setup:
	@bash "$(SCRIPTS)/setup.sh"
