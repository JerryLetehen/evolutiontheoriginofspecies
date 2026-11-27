/**
 * Trait names for buttons and labels. One literal _() per name, so the translation tool finds them.
 * Same list as modules/php/Infrastructure/Text/TraitNames.php.
 */
export function traitName(traitId: string): string {
    switch (traitId) {
        case 'carnivorous': return _('Carnivorous');
        case 'fat_tissue': return _('Fat Tissue');
        case 'high_body_weight': return _('High Body Weight');
        case 'burrowing': return _('Burrowing');
        case 'sharp_vision': return _('Sharp Vision');
        case 'camouflage': return _('Camouflage');
        case 'swimming': return _('Swimming');
        case 'running': return _('Running');
        case 'mimicry': return _('Mimicry');
        case 'tail_loss': return _('Tail Loss');
        case 'poisonous': return _('Poisonous');
        case 'grazing': return _('Grazing');
        case 'piracy': return _('Piracy');
        case 'scavenger': return _('Scavenger');
        case 'hibernation_ability': return _('Hibernation Ability');
        case 'parasite': return _('Parasite');
        case 'communication': return _('Communication');
        case 'cooperation': return _('Cooperation');
        case 'symbiosis': return _('Symbiosis');
        default: return traitId;
    }
}
