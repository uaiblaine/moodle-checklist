my $old = <<'OLD';
            if (!$this->items[$itemid]->is_shown($this->groupings)) {
                continue; // The student does not have this item.
            }
            $newcomment
OLD
chop $old;
my $new = <<'NEW';
            $newcomment
NEW
chop $new;
s/\Q$old\E/$new/ or die "T02 did not match";
