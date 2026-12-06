<?php

namespace App\Traits;

trait HasPlanLimits
{
    /**
     * Get the user's current plan configuration.
     *
     * @return array
     */
    public function getPlanConfig(): array
    {
        $plan = $this->plan ?? 'free';
        return config("plans.{$plan}", config('plans.free'));
    }

    /**
     * Check if the user has reached the maximum number of bots allowed.
     *
     * @param int $currentBotCount
     * @return bool
     */
    public function canCreateMoreBots(int $currentBotCount): bool
    {
        $limit = $this->getPlanConfig()['max_bots'];
        
        if ($limit === -1) {
            return true;
        }

        return $currentBotCount < $limit;
    }

    /**
     * Check if the user has reached the maximum number of projects allowed.
     *
     * @param int $currentProjectCount
     * @return bool
     */
    public function canCreateMoreProjects(int $currentProjectCount): bool
    {
        $limit = $this->getPlanConfig()['max_projects'];
        
        if ($limit === -1) {
            return true;
        }

        return $currentProjectCount < $limit;
    }

    /**
     * Check if the user is allowed to send proactive messages (templates).
     *
     * @return bool
     */
    public function canSendProactiveMessages(): bool
    {
        return (bool) ($this->getPlanConfig()['proactive_messaging'] ?? false);
    }

    /**
     * Check if the user is allowed to use AI-powered bots (LLM).
     *
     * @return bool
     */
    public function canUseAiBots(): bool
    {
        return (bool) ($this->getPlanConfig()['ai_bots'] ?? false);
    }

    /**
     * Check if the user is allowed to configure a custom phone number.
     *
     * @return bool
     */
    public function canUseCustomPhone(): bool
    {
        return (bool) ($this->getPlanConfig()['custom_phone'] ?? false);
    }

    /**
     * Get the maximum number of QR codes allowed by the user's plan (-1 = unlimited).
     *
     * @return int
     */
    public function getMaxQrs(): int
    {
        return (int) ($this->getPlanConfig()['max_qrs'] ?? 5);
    }

    /**
     * Check if the user can create more QR codes under their current plan.
     *
     * @param int $currentQrCount
     * @return bool
     */
    public function canCreateMoreQrs(int $currentQrCount): bool
    {
        $limit = $this->getMaxQrs();

        if ($limit === -1) {
            return true;
        }

        return $currentQrCount < $limit;
    }

    /**
     * Check if the user's plan allows creating WhatsApp service QR codes.
     *
     * @return bool
     */
    public function canUseWhatsappQr(): bool
    {
        return (bool) ($this->getPlanConfig()['whatsapp_qr'] ?? false);
    }
}
