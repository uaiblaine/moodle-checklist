my $old = <<'OLD';
            return $item->is_shown($groupings);
OLD
chop $old;
my $new = <<'NEW';
            return !$item->hidden;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S01 did not match";
