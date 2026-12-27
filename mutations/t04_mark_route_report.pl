my $old = <<'OLD';
                if (!$this->items[$itemid]->is_shown($groupings)) {
                    continue; // The student does not have this item.
                }
                if (!checklist_check
OLD
chop $old;
my $new = <<'NEW';
                if (!checklist_check
NEW
chop $new;
s/\Q$old\E/$new/ or die "T04 did not match";
