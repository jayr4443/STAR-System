<?php

namespace App\Ldap;

use LdapRecord\Models\ActiveDirectory\User as BaseUser;

class User extends BaseUser
{
    /**
     * Override the object classes of the LDAP model.
     * For OpenLDAP, return: ['top', 'inetOrgPerson']
     * For Active Directory, return: ['top', 'person', 'organizationalperson', 'user']
     */
    public function getObjectClasses(): array
    {
        return [
            'top',
            'person',
            'organizationalperson',
            'user',
        ];
    }

    /**
     * Map LDAP group membership to application roles.
     * Customize DN values to match your AD/LDAP group structure.
     */
    public function getAppRole(): string
    {
        $groupMap = [
            'CN=STAR-DO-Admin,OU=Groups,DC=domain,DC=com'         => 'admin',
            'CN=STAR-DO-SalesAdmin,OU=Groups,DC=domain,DC=com'    => 'sales_admin',
            'CN=STAR-DO-Warehouse,OU=Groups,DC=domain,DC=com'     => 'warehouse',
            'CN=STAR-DO-DPC,OU=Groups,DC=domain,DC=com'           => 'dpc',
            'CN=STAR-DO-Finance,OU=Groups,DC=domain,DC=com'       => 'finance',
        ];

        try {
            $groups = $this->groups()->get();
            
            foreach ($groups as $group) {
                $dn = $group->getDn();
                if (isset($groupMap[$dn])) {
                    return $groupMap[$dn];
                }
            }
        } catch (\Exception $e) {
            // Log error if needed
            // \Log::error('Error getting LDAP groups: ' . $e->getMessage());
        }

        // Default role if no matching group found
        return 'warehouse';
    }
}