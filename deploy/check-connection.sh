#!/usr/bin/env bash
#
# Checks that this server can reach everything the setup script needs.
#
# Run it first, before the setup script:
#
#     bash check-connection.sh
#
# It takes about a minute and it never changes anything on the server. If
# something is blocked, it says which thing and what to do about it.

set -u

GREEN=''; RED=''; YELLOW=''; BLUE=''; BOLD=''; RESET=''
if [ -t 1 ]; then
    GREEN=$'\033[32m'; RED=$'\033[31m'; YELLOW=$'\033[33m'; BLUE=$'\033[34m'; BOLD=$'\033[1m'; RESET=$'\033[0m'
fi

FAILED=0

echo "${BLUE}${BOLD}Checking that this server can reach the internet${RESET}"
echo "This takes about a minute."
echo

# --- 1. The operating system ------------------------------------------------
echo "${BOLD}1. The operating system${RESET}"
if [ -f /etc/os-release ]; then
    . /etc/os-release
    echo "   ${GREEN}OK${RESET}  ${PRETTY_NAME}"
    case "$ID" in
        ubuntu)
            if [ "$VERSION_ID" != "22.04" ] && [ "$VERSION_ID" != "24.04" ]; then
                echo "   ${YELLOW}!${RESET}  Ubuntu ${VERSION_ID} is older than this script was tested on."
                echo "      Ubuntu 22.04 or 24.04 is recommended."
            fi
            ;;
        debian)
            echo "   ${YELLOW}!${RESET}  This script was written for Ubuntu. Debian may work but is untested."
            ;;
        *)
            echo "   ${YELLOW}!${RESET}  This script was written for Ubuntu."
            ;;
    esac
else
    echo "   ${RED}FAIL${RESET}  Could not identify the operating system."
    FAILED=1
fi
echo

# --- 2. The tools that must already be there -------------------------------
echo "${BOLD}2. The tools the script needs${RESET}"
for tool in curl gpg apt-get sudo; do
    if command -v "$tool" >/dev/null 2>&1; then
        echo "   ${GREEN}OK${RESET}  $tool"
    else
        echo "   ${RED}FAIL${RESET}  $tool is missing. Install it with: apt-get install -y $tool"
        FAILED=1
    fi
done
echo

# --- 3. The addresses the setup script downloads from -----------------------
echo "${BOLD}3. The addresses the setup script downloads from${RESET}"
echo "   (each one is given 20 seconds, so a blocked address shows up here)"
echo

check_url() {
    local name="$1" url="$2"
    local code
    code=$(curl --silent --output /dev/null --write-out '%{http_code}' \
                  --connect-timeout 10 --max-time 20 "$url" 2>/dev/null)
    if [ "$code" = "000" ]; then
        echo "   ${RED}FAIL${RESET}  ${name} could not be reached (${url})"
        echo "         The server cannot get out to the internet, or this address"
        echo "         is blocked. Check any firewall or proxy on the server."
        FAILED=1
    elif [ "${code:0:1}" = "2" ] || [ "${code:0:1}" = "3" ]; then
        echo "   ${GREEN}OK${RESET}  ${name} (HTTP ${code})"
    else
        echo "   ${YELLOW}!${RESET}  ${name} answered with HTTP ${code} (${url})"
    fi
}

check_url "Ubuntu packages" "http://archive.ubuntu.com/ubuntu/dists/jammy/Release"
check_url "Composer signature" "https://composer.github.io/installer.sig"
check_url "Composer installer" "https://getcomposer.org/installer"
check_url "PHP repository (PPA)" "https://ppa.launchpadcontent.net/ondrej/php/ubuntu/dists/jammy/Release"
check_url "Node.js repository" "https://deb.nodesource.com/node_22.x/dists/nodistro/Release"
check_url "Node.js signing key" "https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key"
echo

# --- 4. The apt lock --------------------------------------------------------
echo "${BOLD}4. The package manager${RESET}"
if fuser /var/lib/dpkg/lock-frontend >/dev/null 2>&1; then
    echo "   ${YELLOW}!${RESET}  Another package manager is running. The setup will wait for it."
    echo "      If nothing appears to happen, run:  sudo killall apt apt-get dpkg"
else
    echo "   ${GREEN}OK${RESET}  The package manager is free."
fi
echo

# --- 5. Memory and disk -----------------------------------------------------
echo "${BOLD}5. Memory and disk space${RESET}"
MEM_MB=$(free -m 2>/dev/null | awk '/^Mem:/ {print $2}')
if [ -n "${MEM_MB:-}" ]; then
    echo "   ${GREEN}OK${RESET}  ${MEM_MB} MB of memory"
    if [ "$MEM_MB" -lt 1024 ]; then
        echo "   ${YELLOW}!${RESET}  This is a small server. The setup adds swap, but 1 GB is tight."
    fi
else
    echo "   ${YELLOW}!${RESET}  Could not read the memory size."
fi

DISK=$(df -h / | awk 'NR==2 {print $4}')
echo "   ${GREEN}OK${RESET}  ${DISK} free on the system disk"
echo

# --- 6. Port 22 -------------------------------------------------------------
echo "${BOLD}6. Whether you are still connected${RESET}"
echo "   ${GREEN}OK${RESET}  You are connected over SSH, so port 22 is open."
echo

# --- The result -------------------------------------------------------------
echo "=============================================================================="
if [ "$FAILED" -eq 0 ]; then
    echo "${GREEN}${BOLD}Everything the setup script needs is available.${RESET}"
    echo "Run the setup script now:"
    echo
    echo "    bash /root/setup-server.sh"
else
    echo "${RED}${BOLD}Something needs fixing before the setup can run.${RESET}"
    echo "The lines marked FAIL above explain what is wrong."
    echo "Send this whole output to your developer."
fi
echo "=============================================================================="
echo

exit "$FAILED"
