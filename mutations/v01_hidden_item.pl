my $old = <<'OLD';
        if ($this->hidden) {
            return false;
        }
        return $groupings
OLD
chop $old;
my $new = <<'NEW';
        return $groupings
NEW
chop $new;
s/\Q$old\E/$new/ or die "V01 did not match";
