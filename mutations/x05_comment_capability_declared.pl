my $old = <<'OLD';
'capabilities' => 'mod/checklist:updateown',
    ],
    'mod_checklist_update_item_state'
OLD
chop $old;
my $new = <<'NEW';
'capabilities' => 'mod/checklist:view, mod/checklist:updateown',
    ],
    'mod_checklist_update_item_state'
NEW
chop $new;
s/\Q$old\E/$new/ or die "X05 did not match";
