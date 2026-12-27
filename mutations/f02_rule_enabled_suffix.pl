my $old = <<'OLD';
        $suffix = $this->get_completion_suffix();
        return (!empty
OLD
chop $old;
my $new = <<'NEW';
        $suffix = '';
        return (!empty
NEW
chop $new;
s/\Q$old\E/$new/ or die "F02 did not match";
