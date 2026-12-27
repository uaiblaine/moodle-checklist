my $old = <<'OLD';
            if (!$item->is_shown($this->groupings)) {
                continue;
            }
            while (($useritem
OLD
chop $old;
my $new = <<'NEW';
            while (($useritem
NEW
chop $new;
s/\Q$old\E/$new/ or die "W07 did not match";
